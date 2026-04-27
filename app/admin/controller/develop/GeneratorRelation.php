<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\admin\entity\develop\GeneratorRelation as GeneratorRelationEntity;
use think\Request;
use think\facade\Db;

class GeneratorRelation extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new GeneratorRelationEntity();
    }

    /**
     * 获取表的关联关系
     */
    public function getTableRelations(Request $request)
    {
        $tableId = $request->param('table_id');

        if (empty($tableId)) {
            return $this->error('参数错误');
        }

        try {
            $relations = $this->entity->where('table_id', $tableId)->order('sort asc')->select();

            return $this->success(['relations' => $relations]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 保存表关联关系
     */
    public function saveTableRelations(Request $request)
    {
        $params = $request->param();
        $tableId = $params['table_id'] ?? 0;
        $relations = $params['relations'] ?? [];

        if (empty($tableId)) {
            return $this->error('参数错误');
        }

        try {
            $this->entity->startTrans();

            // 删除原有关联关系
            $this->entity->where('table_id', $tableId)->delete();

            // 保存新关联关系
            foreach ($relations as $index => $relation) {
                if (!empty($relation['relation_name']) && !empty($relation['foreign_table'])) {
                    $relationData = [
                        'table_id' => $tableId,
                        'relation_type' => $relation['relation_type'] ?? 'belongsTo',
                        'relation_name' => $relation['relation_name'],
                        'foreign_table' => $relation['foreign_table'],
                        'foreign_key' => $relation['foreign_key'] ?? '',
                        'local_key' => $relation['local_key'] ?? 'id',
                        'pivot_table' => $relation['pivot_table'] ?? null,
                        'relation_model' => $relation['relation_model'] ?? '',
                        'display_field' => $relation['display_field'] ?? 'name',
                        'is_show_in_list' => $relation['is_show_in_list'] ?? false,
                        'is_show_in_form' => $relation['is_show_in_form'] ?? false,
                        'auto_write' => $relation['auto_write'] ?? false,
                        'sort' => $index + 1,
                    ];

                    $this->entity->create($relationData);
                }
            }

            $this->entity->commit();

            return $this->success([], '保存成功');
        } catch (\Exception $e) {
            $this->entity->rollback();
            return $this->error('保存失败：' . $e->getMessage());
        }
    }

    /**
     * 保存关联关系（别名方法）
     */
    public function saveRelations(Request $request)
    {
        return $this->saveTableRelations($request);
    }

    /**
     * 获取所有可关联的表列表
     */
    public function getAvailableTables()
    {
        try {
            // 获取数据库中所有表
            $tables = Db::query("SHOW TABLES");
            $tableList = [];

            foreach ($tables as $table) {
                $tableName = array_values($table)[0];

                // 获取表注释
                $tableInfo = Db::query("SHOW TABLE STATUS WHERE Name = ?", [$tableName]);
                $comment = $tableInfo[0]['Comment'] ?? '';

                $tableList[] = [
                    'table_name' => preg_replace('/^[a-z]+_/', '', $tableName), // 去除表前缀
                    'table_comment' => $comment,
                    'model_name' => $this->parseTableNameToModelName($tableName),
                ];
            }

            return $this->success(['tables' => $tableList]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 获取表的字段列表
     */
    public function getTableColumns(Request $request)
    {
        $tableName = $request->param('table_name');

        if (empty($tableName)) {
            return $this->error('参数错误');
        }

        try {
            // 从数据库配置中获取表前缀
            $prefix = config('database.connections.mysql.prefix', '');
            $actualTableName = $prefix . $tableName;

            $columns = Db::query("SHOW FULL COLUMNS FROM `{$actualTableName}`");

            $columnList = [];
            foreach ($columns as $column) {
                $columnList[] = [
                    'column_name' => $column['Field'],
                    'column_comment' => $column['Comment'],
                    'column_type' => $column['Type'],
                    'is_primary' => $column['Key'] === 'PRI',
                ];
            }

            return $this->success(['columns' => $columnList]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 解析表名为模型名
     */
    private function parseTableNameToModelName(string $tableName): string
    {
        // 移除表前缀
        $tableName = preg_replace('/^[a-z]+_/', '', $tableName);

        // 转换为驼峰命名
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $tableName)));
    }

    /**
     * 生成关联关系预览代码
     */
    public function previewRelationCode(Request $request)
    {
        $params = $request->param();
        $relationType = $params['relation_type'] ?? 'belongsTo';
        $relationName = $params['relation_name'] ?? '';
        $foreignTable = $params['foreign_table'] ?? '';
        $foreignKey = $params['foreign_key'] ?? '';
        $localKey = $params['local_key'] ?? 'id';
        $relationModel = $params['relation_model'] ?? '';
        $pivotTable = $params['pivot_table'] ?? '';

        try {
            $code = $this->generateRelationCode($relationType, $relationName, $foreignTable, $foreignKey, $localKey, $relationModel, $pivotTable);

            return $this->success(['code' => $code]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 生成关联关系代码
     */
    private function generateRelationCode(string $relationType, string $relationName, string $foreignTable, string $foreignKey, string $localKey, string $relationModel, string $pivotTable = ''): string
    {
        switch ($relationType) {
            case 'hasOne':
                return "/**\n * {$relationName}\n */\npublic function {$relationName}()\n{\n    return \$this->hasOne({$relationModel}::class, '{$foreignKey}', '{$localKey}');\n}";

            case 'hasMany':
                return "/**\n * {$relationName}\n */\npublic function {$relationName}()\n{\n    return \$this->hasMany({$relationModel}::class, '{$foreignKey}', '{$localKey}');\n}";

            case 'belongsTo':
                return "/**\n * {$relationName}\n */\npublic function {$relationName}()\n{\n    return \$this->belongsTo({$relationModel}::class, '{$foreignKey}', '{$localKey}');\n}";

            case 'belongsToMany':
                return "/**\n * {$relationName}\n */\npublic function {$relationName}()\n{\n    return \$this->belongsToMany({$relationModel}::class, '{$pivotTable}', '{$foreignKey}', '{$localKey}');\n}";

            default:
                return '';
        }
    }
}
