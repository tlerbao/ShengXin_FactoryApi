<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\admin\entity\develop\GeneratorTable as GeneratorTableEntity;
use think\Request;

/**
 * @property GeneratorTableEntity $entity
 */
class GeneratorTable extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new GeneratorTableEntity();
    }

    /**
     * 获取数据库表列表
     */
    public function getTables()
    {
        try {
            $tables = $this->entity->getDatabaseTables();
            return $this->success(['tables' => $tables]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 导入数据库表
     */
    public function importTable(Request $request)
    {
        $tableName = $request->param('table_name');

        if (empty($tableName)) {
            return $this->error('请选择要导入的表');
        }

        try {
            // 检查是否已经导入过
            $existTable = $this->entity
                ->where('table_name', $tableName)
                ->find();

            if ($existTable) {
                return $this->error('该表已经导入过了');
            }

            // 获取表结构信息
            $tableInfo = $this->entity->getDatabaseTableInfo($tableName);

            // 解析类名
            $className = $this->parseTableNameToClassName($tableName);

            // 创建表记录
            $tableData = [
                'table_name' => $tableName,
                'table_comment' => $tableInfo['table_info']['Comment'] ?? '',
                'class_name' => $className,
                'module_name' => '', // 默认admin模块
                'controller_name' => $className,
                'entity_name' => $className,
                'model_name' => $className,
                'menu_name' => $tableInfo['table_info']['Comment'] ?? $className,
                'author' => 'CodeGenerator',
            ];

            $this->entity->startTrans();

            try {
                $tableRecord = $this->entity->create($tableData);

                // 导入字段信息
                $this->importTableColumns($tableRecord['id'], $tableInfo['columns']);

                $this->entity->commit();

                return $this->success(['table_id' => $tableRecord['id']], '导入成功');
            } catch (\Exception $e) {
                $this->entity->rollback();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->error('导入失败：' . $e->getMessage());
        }
    }

    /**
     * 获取表详情（包含字段信息）
     */
    public function getTableDetail(Request $request)
    {
        $tableId = $request->param('id');

        if (empty($tableId)) {
            return $this->error('参数错误');
        }

        try {
            $table = $this->entity
                ->with(['columns' => function ($query) {
                    $query->order('sort asc, id asc');
                }, 'relations'])
                ->find($tableId);

            if (!$table) {
                return $this->error('表信息不存在');
            }

            return $this->success(['table' => $table]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 表详情接口（别名方法）
     */
    public function detail(Request $request)
    {
        return $this->getTableDetail($request);
    }

    /**
     * 保存表配置
     */
    public function saveTableConfig(Request $request)
    {
        $params = $request->param();
        $tableId = $params['table_id'] ?? 0;

        if (empty($tableId)) {
            return $this->error('参数错误');
        }

        try {
            $this->entity->startTrans();

            try {
                // 更新表基础信息
                $tableData = [
                    'class_name' => $params['class_name'] ?? '',
                    'module_name' => $params['module_name'] ?? 'admin',
                    'controller_name' => $params['controller_name'] ?? '',
                    'entity_name' => $params['entity_name'] ?? '',
                    'model_name' => $params['model_name'] ?? '',
                    'menu_name' => $params['menu_name'] ?? '',
                    'menu_parent_id' => $params['menu_parent_id'] ?? null,
                    'menu_icon' => $params['menu_icon'] ?? '',
                    'menu_sort' => $params['menu_sort'] ?? 100,
                    'is_paginate' => $params['is_paginate'] ?? true,
                    'is_tree' => $params['is_tree'] ?? false,
                    'tree_id' => $params['tree_id'] ?? null,
                    'tree_parent_id' => $params['tree_parent_id'] ?? null,
                    'tree_name' => $params['tree_name'] ?? null,
                    'is_export' => $params['is_export'] ?? false,
                    'is_batch_delete' => $params['is_batch_delete'] ?? true,
                    'delete_type' => $params['delete_type'] ?? 1,
                    'auto_create_menu' => $params['auto_create_menu'] ?? false,
                ];

                $this->entity->where('id', $tableId)->update($tableData);

                // 更新字段配置
                if (!empty($params['columns'])) {
                    $this->saveColumnsConfig($tableId, $params['columns']);
                }

                $this->entity->commit();

                return $this->success([], '保存成功');
            } catch (\Exception $e) {
                $this->entity->rollback();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->error('保存失败：' . $e->getMessage());
        }
    }

    /**
     * 导入表字段信息
     */
    private function importTableColumns(int $tableId, array $columns)
    {
        $columnModel = new \app\common\model\GeneratorColumn();
        $sort = 0;

        foreach ($columns as $column) {
            $columnName = $column['Field'];
            $columnType = $column['Type'];
            $columnComment = $column['Comment'];

            // 解析字段属性
            $isPrimary = $column['Key'] === 'PRI';
            $isNullable = $column['Null'] === 'YES';
            $defaultValue = $column['Default'];

            // 系统固定字段处理
            $isSystemField = in_array($columnName, ['id', 'created_at', 'updated_at', 'deleted_at']);

            $columnData = [
                'table_id' => $tableId,
                'column_name' => $columnName,
                'column_comment' => $columnComment,
                'column_type' => $columnType,
                'is_primary' => $isPrimary,
                'is_required' => !$isNullable && !$isPrimary && $columnName !== 'deleted_at',
                'is_nullable' => $isNullable,
                'default_value' => $defaultValue,
                'field_label' => $columnComment ?: $this->parseColumnNameToLabel($columnName),
                'form_component' => $this->entity->parseColumnToFormComponent($columnType, $columnName),
                'is_list' => !$isSystemField || in_array($columnName, ['created_at', 'updated_at']),
                'is_form' => !$isPrimary && !in_array($columnName, ['created_at', 'updated_at', 'deleted_at']),
                'is_search' => !$isSystemField && $this->entity->parseColumnToSearchType($columnType, $columnName) !== null,
                'search_type' => $this->entity->parseColumnToSearchType($columnType, $columnName),
                'is_sortable' => in_array($columnName, ['id', 'sort', 'created_at', 'updated_at']),
                'sort' => $sort++,
            ];

            $columnModel->create($columnData);
        }
    }

    /**
     * 保存字段配置
     */
    private function saveColumnsConfig(int $tableId, array $columns)
    {
        $columnModel = new \app\common\model\GeneratorColumn();

        foreach ($columns as $column) {
            if (!empty($column['id'])) {
                $columnModel->where('id', $column['id'])->update($column);
            }
        }
    }

    /**
     * 解析表名为类名
     */
    private function parseTableNameToClassName(string $tableName): string
    {
        // 移除表前缀
        $tableName = preg_replace('/^[a-z]+_/', '', $tableName);

        // 转换为驼峰命名
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $tableName)));
    }

    /**
     * 解析字段名为标签
     */
    private function parseColumnNameToLabel(string $columnName): string
    {
        $labelMap = [
            'id' => 'ID',
            'name' => '名称',
            'title' => '标题',
            'status' => '状态',
            'type' => '类型',
            'sort' => '排序',
            'created_at' => '创建时间',
            'updated_at' => '更新时间',
            'deleted_at' => '删除时间',
            'description' => '描述',
            'remark' => '备注',
            'content' => '内容',
            'image' => '图片',
            'avatar' => '头像',
            'logo' => 'LOGO',
            'phone' => '手机号',
            'email' => '邮箱',
            'password' => '密码',
        ];

        return $labelMap[$columnName] ?? ucfirst(str_replace('_', ' ', $columnName));
    }
}
