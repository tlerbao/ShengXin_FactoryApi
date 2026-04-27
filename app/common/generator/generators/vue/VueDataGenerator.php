<?php

namespace app\common\generator\generators\vue;

use app\common\generator\generators\base\BaseGenerator;

/**
 * Vue数据配置生成器
 */
class VueDataGenerator extends BaseGenerator
{
    /**
     * 生成器类型
     */
    protected string $type = 'vue_data';

    /**
     * 生成器描述
     */
    protected string $description = '生成Vue数据配置文件';

    /**
     * 获取文件语言类型
     *
     * @return string
     */
    protected function getLanguage(): string
    {
        return 'typescript';
    }

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string
    {
        return "apps/web-ele/src/views/{$table['module_name']}/" . strtolower($table['class_name']) . "/data.ts";
    }

    /**
     * 获取文件名
     *
     * @param array $table 表信息
     * @return string
     */
    protected function getFileName(array $table): string
    {
        return 'data.ts';
    }

    /**
     * 生成文件内容
     *
     * @param array $table 表信息
     * @return string
     */
    protected function generateContent(array $table): string
    {
        $templatePath = $this->config->getGeneratorConfig('vue_data')['template'];
        $vars = $this->prepareTemplateVars($table);

        // 生成API接口配置
        $vars['apiEndpoints'] = $this->generateApiEndpoints($table);

        // 生成TypeScript类型定义
        $vars['typeDefinitions'] = $this->generateTypeDefinitions($table);

        // 生成表单字段配置
        $vars['formFields'] = $this->generateFormFields($vars['formColumns'], $vars['relations']);

        // 生成列表列配置
        $vars['listColumns'] = $this->generateListColumns($vars['listColumns'], $vars['relations']);

        // 生成搜索字段配置
        $vars['searchFields'] = $this->generateSearchFields($vars['searchColumns']);

        return $this->renderTemplate($templatePath, $vars);
    }

    /**
     * 生成API接口配置
     *
     * @param array $table 表信息
     * @return string
     */
    private function generateApiEndpoints(array $table): string
    {
        $moduleName = $table['module_name'];
        $lowerClassName = strtolower($table['class_name']);

        $endpoints = [
            "getList: '/{$moduleName}/{$lowerClassName}/list'",
            "getDetail: '/{$moduleName}/{$lowerClassName}/detail'",
            "create: '/{$moduleName}/{$lowerClassName}/create'",
            "update: '/{$moduleName}/{$lowerClassName}/update'",
            "delete: '/{$moduleName}/{$lowerClassName}/delete'",
            "batchDelete: '/{$moduleName}/{$lowerClassName}/batch-delete'",
        ];

        // 如果有状态字段，添加状态切换接口
        $hasStatusField = false;
        $columns = is_object($table['columns']) ? $table['columns']->toArray() : $table['columns'];
        foreach ($columns as $column) {
            if (strpos($column['column_name'], 'status') !== false) {
                $hasStatusField = true;
                break;
            }
        }

        if ($hasStatusField) {
            $endpoints[] = "toggleStatus: '/{$moduleName}/{$lowerClassName}/toggle-status'";
        }

        return implode(",\n  ", $endpoints);
    }

    /**
     * 生成TypeScript类型定义
     *
     * @param array $table 表信息
     * @return string
     */
    private function generateTypeDefinitions(array $table): string
    {
        $columns = is_object($table['columns']) ? $table['columns']->toArray() : $table['columns'];

        $properties = [];
        foreach ($columns as $column) {
            $type = $this->getTypeScriptType($column);
            $optional = $column['is_required'] ? '' : '?';
            $properties[] = "  {$column['column_name']}{$optional}: {$type};";
        }

        $typeName = $table['class_name'];
        $typeDefinition = "/**\n * {$table['table_comment']}类型定义\n */\nexport interface {$typeName} {\n" . implode("\n", $properties) . "\n}";

        // 生成列表查询参数类型
        $queryType = "/**\n * {$table['table_comment']}查询参数\n */\nexport interface {$typeName}Query {\n  page?: number;\n  limit?: number;\n  keyword?: string;\n";

        // 添加搜索字段
        foreach ($columns as $column) {
            if ($column['is_search']) {
                $type = $this->getTypeScriptType($column);
                $queryType .= "  {$column['column_name']}?: {$type};\n";
            }
        }

        $queryType .= "}";

        return $typeDefinition . "\n\n" . $queryType;
    }

    /**
     * 获取TypeScript类型
     *
     * @param array $column 字段信息
     * @return string
     */
    private function getTypeScriptType(array $column): string
    {
        $dataType = $column['data_type'] ?? '';

        switch ($dataType) {
            case 'int':
            case 'integer':
            case 'bigint':
            case 'smallint':
            case 'tinyint':
                return 'number';

            case 'decimal':
            case 'float':
            case 'double':
                return 'number';

            case 'date':
            case 'datetime':
            case 'timestamp':
                return 'string';

            case 'boolean':
            case 'bool':
                return 'boolean';

            default:
                return 'string';
        }
    }

    /**
     * 生成表单字段配置
     *
     * @param array $formColumns 表单字段列表
     * @param array $relations 关联关系列表
     * @return string
     */
    private function generateFormFields(array $formColumns, array $relations = []): string
    {
        $fields = [];

        foreach ($formColumns as $column) {
            $field = [
                'component' => "'{$this->getFormComponent($column)}'",
                'fieldName' => "'{$column['column_name']}'",
                'label' => "'{$this->getFieldLabel($column)}'",
            ];

            // 添加验证规则
            if ($this->isFieldRequired($column)) {
                $field['rules'] = $this->generateValidationRules($column);
            }

            // 特殊组件配置
            $field = $this->configureSpecialComponents($field, $column, $relations);

            $fieldStr = $this->buildFieldString($field);
            $fields[] = $fieldStr;
        }

        return implode(",\n", $fields);
    }

    /**
     * 生成列表列配置
     *
     * @param array $listColumns 列表字段列表
     * @param array $relations 关联关系列表
     * @return string
     */
    private function generateListColumns(array $listColumns, array $relations = []): string
    {
        $columns = [];

        foreach ($listColumns as $column) {
            $col = [
                'field' => "'{$column['column_name']}'",
                'title' => "'{$this->getFieldLabel($column)}'",
            ];

            // 设置列宽
            if (!empty($column['list_width'])) {
                $col['width'] = $column['list_width'];
            }

            // 特殊字段处理
            $col = $this->configureSpecialColumns($col, $column);

            $colStr = $this->buildColumnString($col);
            $columns[] = $colStr;
        }

        return implode(",\n", $columns);
    }

    /**
     * 生成搜索字段配置
     *
     * @param array $searchColumns 搜索字段列表
     * @return string
     */
    private function generateSearchFields(array $searchColumns): string
    {
        $fields = [];

        foreach ($searchColumns as $column) {
            $field = [
                'component' => "'Input'",
                'fieldName' => "'{$column['column_name']}'",
                'label' => "'{$this->getFieldLabel($column)}'",
                'placeholder' => "'请输入{$this->getFieldLabel($column)}'",
            ];

            $fieldStr = $this->buildFieldString($field);
            $fields[] = $fieldStr;
        }

        return implode(",\n", $fields);
    }

    /**
     * 生成验证规则
     *
     * @param array $column 字段信息
     * @return string
     */
    private function generateValidationRules(array $column): string
    {
        $rules = [];

        // 必填验证
        if ($this->isFieldRequired($column)) {
            $rules[] = "z.string().min(1, '{$this->getFieldLabel($column)}不能为空')";
        }

        // 根据字段类型添加其他验证规则
        $rules = array_merge($rules, $this->getTypeSpecificRules($column));

        return implode(' ', $rules);
    }

    /**
     * 获取类型特定的验证规则
     *
     * @param array $column 字段信息
     * @return array
     */
    private function getTypeSpecificRules(array $column): array
    {
        $rules = [];
        $columnName = $column['column_name'];

        // 邮箱验证
        if (strpos($columnName, 'email') !== false) {
            $rules[] = ".email('邮箱格式不正确')";
        }

        // 手机号验证
        if (strpos($columnName, 'phone') !== false || strpos($columnName, 'mobile') !== false) {
            $rules[] = ".regex(/^1[3-9]\\d{9}$/, '手机号格式不正确')";
        }

        return $rules;
    }

    /**
     * 配置特殊组件
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @param array $relations 关联关系列表
     * @return array
     */
    private function configureSpecialComponents(array $field, array $column, array $relations): array
    {
        $component = $column['form_component'] ?? 'Input';

        switch ($component) {
            case 'RadioGroup':
                $field['componentProps'] = "{\n      options: [\n        { label: '启用', value: 1 },\n        { label: '禁用', value: 2 },\n      ],\n    }";
                break;

            case 'Select':
                $field = $this->configureSelectComponent($field, $column, $relations);
                break;

            case 'InputNumber':
                $field['componentProps'] = "{\n      min: 0,\n    }";
                break;

            case 'Input':
                if (strpos($column['column_name'], 'description') !== false) {
                    $field['componentProps'] = "{\n      type: 'textarea',\n      rows: 3,\n    }";
                }
                break;
        }

        return $field;
    }

    /**
     * 配置Select组件
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @param array $relations 关联关系列表
     * @return array
     */
    private function configureSelectComponent(array $field, array $column, array $relations): array
    {
        // 检查是否为关联字段
        $isRelation = false;
        foreach ($relations as $relation) {
            if (($relation['foreign_key'] ?? '') === $column['column_name'] && ($relation['is_show_in_form'] ?? false)) {
                $isRelation = true;
                $field['componentProps'] = "{\n      // TODO: 从API获取{$relation['foreign_table']}选项\n      options: [],\n    }";
                break;
            }
        }

        if (!$isRelation) {
            $field['componentProps'] = "{\n      options: [\n        // TODO: 添加选项\n      ],\n    }";
        }

        return $field;
    }

    /**
     * 配置特殊列
     *
     * @param array $col 列配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureSpecialColumns(array $col, array $column): array
    {
        $columnName = $column['column_name'];

        if ($columnName === 'id') {
            $col['width'] = '80';
        } elseif (strpos($columnName, 'status') !== false) {
            $col['cellRender'] = "CellSwitch";
            $col['width'] = '100';
        } elseif (strpos($columnName, 'time') !== false || strpos($columnName, 'date') !== false) {
            $col['width'] = '180';
            $col['sortable'] = 'true';
        } elseif (strpos($columnName, 'image') !== false || strpos($columnName, 'avatar') !== false || strpos($columnName, 'logo') !== false) {
            $col['cellRender'] = "CellImage";
            $col['width'] = '100';
        }

        return $col;
    }

    /**
     * 构建字段字符串
     *
     * @param array $field 字段配置
     * @return string
     */
    private function buildFieldString(array $field): string
    {
        $fieldStr = "  {\n";
        foreach ($field as $key => $value) {
            $fieldStr .= "    {$key}: {$value},\n";
        }
        $fieldStr .= "  }";

        return $fieldStr;
    }

    /**
     * 构建列字符串
     *
     * @param array $col 列配置
     * @return string
     */
    private function buildColumnString(array $col): string
    {
        $colStr = "  {\n";
        foreach ($col as $key => $value) {
            $colStr .= "    {$key}: {$value},\n";
        }
        $colStr .= "  }";

        return $colStr;
    }
}
