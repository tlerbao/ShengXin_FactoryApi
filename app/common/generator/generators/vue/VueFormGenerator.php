<?php

namespace app\common\generator\generators\vue;

use app\common\generator\generators\base\BaseGenerator;

/**
 * Vue表单页面生成器
 */
class VueFormGenerator extends BaseGenerator
{
    /**
     * 生成器类型
     */
    protected string $type = 'vue_form';

    /**
     * 生成器描述
     */
    protected string $description = '生成Vue表单页面';

    /**
     * 获取文件语言类型
     *
     * @return string
     */
    protected function getLanguage(): string
    {
        return 'vue';
    }

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string
    {
        return "apps/web-ele/src/views/{$table['module_name']}/" . strtolower($table['class_name']) . "/modules/form.vue";
    }

    /**
     * 获取文件名
     *
     * @param array $table 表信息
     * @return string
     */
    protected function getFileName(array $table): string
    {
        return 'form.vue';
    }

    /**
     * 生成文件内容
     *
     * @param array $table 表信息
     * @return string
     */
    protected function generateContent(array $table): string
    {
        $templatePath = $this->config->getGeneratorConfig('vue_form')['template'];
        $vars = $this->prepareTemplateVars($table);

        // 生成表单字段配置
        $vars['formFields'] = $this->generateFormFields($vars['formColumns'], $vars['relations']);

        return $this->renderTemplate($templatePath, $vars);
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
            $field = $this->buildBasicFieldConfig($column);

            // 添加验证规则
            if ($this->isFieldRequired($column)) {
                $field['rules'] = $this->generateValidationRules($column);
            }

            // 配置特殊组件
            $field = $this->configureSpecialComponents($field, $column, $relations);

            $fieldStr = $this->buildFieldString($field);
            $fields[] = $fieldStr;
        }

        return implode(",\n", $fields);
    }

    /**
     * 构建基础字段配置
     *
     * @param array $column 字段信息
     * @return array
     */
    private function buildBasicFieldConfig(array $column): array
    {
        return [
            'component' => "'{$this->getFormComponent($column)}'",
            'fieldName' => "'{$column['column_name']}'",
            'label' => "'{$this->getFieldLabel($column)}'",
        ];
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

        return implode(', ', $rules);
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
        $dataType = $column['data_type'] ?? '';

        // 邮箱验证
        if (strpos($columnName, 'email') !== false) {
            $rules[] = "z.string().email('邮箱格式不正确')";
        }

        // 手机号验证
        if (strpos($columnName, 'phone') !== false || strpos($columnName, 'mobile') !== false) {
            $rules[] = "z.string().regex(/^1[3-9]\\d{9}$/, '手机号格式不正确')";
        }

        // URL验证
        if (strpos($columnName, 'url') !== false || strpos($columnName, 'link') !== false) {
            $rules[] = "z.string().url('URL格式不正确')";
        }

        // 数字类型验证
        if (in_array($dataType, ['int', 'integer', 'bigint', 'smallint', 'tinyint'])) {
            $rules[] = "z.number().int('必须是整数')";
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
                $field = $this->configureRadioGroup($field, $column);
                break;

            case 'Select':
                $field = $this->configureSelect($field, $column, $relations);
                break;

            case 'InputNumber':
                $field = $this->configureInputNumber($field, $column);
                break;

            case 'Input':
                $field = $this->configureInput($field, $column);
                break;

            case 'DatePicker':
                $field = $this->configureDatePicker($field, $column);
                break;

            case 'TimePicker':
                $field = $this->configureTimePicker($field, $column);
                break;
        }

        return $field;
    }

    /**
     * 配置单选框组
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureRadioGroup(array $field, array $column): array
    {
        $columnName = $column['column_name'];

        // 默认状态字段配置
        if (strpos($columnName, 'status') !== false) {
            $field['componentProps'] = "{\n      options: [\n        { label: '启用', value: 1 },\n        { label: '禁用', value: 2 },\n      ],\n    }";
            $field['defaultValue'] = '1';
        } else {
            $field['componentProps'] = "{\n      options: [\n        // TODO: 配置选项\n      ],\n    }";
        }

        return $field;
    }

    /**
     * 配置选择器
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @param array $relations 关联关系列表
     * @return array
     */
    private function configureSelect(array $field, array $column, array $relations): array
    {
        // 检查是否为关联字段
        $isRelation = false;
        foreach ($relations as $relation) {
            if (($relation['foreign_key'] ?? '') === $column['column_name'] && ($relation['is_show_in_form'] ?? false)) {
                $isRelation = true;
                $field['componentProps'] = "{\n      // TODO: 从API获取{$relation['foreign_table']}选项\n      options: [],\n      placeholder: '请选择{$this->getFieldLabel($column)}',\n    }";
                break;
            }
        }

        if (!$isRelation) {
            $field['componentProps'] = "{\n      options: [\n        // TODO: 添加选项\n      ],\n      placeholder: '请选择{$this->getFieldLabel($column)}',\n    }";
        }

        return $field;
    }

    /**
     * 配置数字输入框
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureInputNumber(array $field, array $column): array
    {
        $props = [
            'min' => 0,
        ];

        // 根据字段名设置不同的限制
        $columnName = $column['column_name'];
        if (strpos($columnName, 'age') !== false) {
            $props['min'] = 0;
            $props['max'] = 150;
        } elseif (strpos($columnName, 'price') !== false || strpos($columnName, 'money') !== false) {
            $props['min'] = 0;
            $props['precision'] = 2;
        } elseif (strpos($columnName, 'percent') !== false) {
            $props['min'] = 0;
            $props['max'] = 100;
        }

        $field['componentProps'] = $this->formatComponentProps($props);
        return $field;
    }

    /**
     * 配置输入框
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureInput(array $field, array $column): array
    {
        $columnName = $column['column_name'];

        if (strpos($columnName, 'description') !== false || strpos($columnName, 'content') !== false) {
            $field['componentProps'] = "{\n      type: 'textarea',\n      rows: 3,\n    }";
        } elseif (strpos($columnName, 'password') !== false) {
            $field['componentProps'] = "{\n      type: 'password',\n      placeholder: '请输入密码',\n    }";
        } else {
            $field['componentProps'] = "{\n      placeholder: '请输入{$this->getFieldLabel($column)}',\n    }";
        }

        return $field;
    }

    /**
     * 配置日期选择器
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureDatePicker(array $field, array $column): array
    {
        $columnName = $column['column_name'];

        if (strpos($columnName, 'datetime') !== false) {
            $field['componentProps'] = "{\n      type: 'datetime',\n      placeholder: '请选择日期时间',\n    }";
        } elseif (strpos($columnName, 'time') !== false) {
            $field['componentProps'] = "{\n      type: 'time',\n      placeholder: '请选择时间',\n    }";
        } else {
            $field['componentProps'] = "{\n      type: 'date',\n      placeholder: '请选择日期',\n    }";
        }

        return $field;
    }

    /**
     * 配置时间选择器
     *
     * @param array $field 字段配置
     * @param array $column 字段信息
     * @return array
     */
    private function configureTimePicker(array $field, array $column): array
    {
        $field['componentProps'] = "{\n      placeholder: '请选择时间',\n    }";
        return $field;
    }

    /**
     * 格式化组件属性
     *
     * @param array $props 属性数组
     * @return string
     */
    private function formatComponentProps(array $props): string
    {
        $lines = ['{'];
        foreach ($props as $key => $value) {
            $lines[] = "      {$key}: " . (is_string($value) ? "'{$value}'" : $value) . ",";
        }
        $lines[] = '    }';

        return implode("\n", $lines);
    }

    /**
     * 构建字段字符串
     *
     * @param array $field 字段配置
     * @return string
     */
    private function buildFieldString(array $field): string
    {
        $fieldStr = "    {\n";
        foreach ($field as $key => $value) {
            $fieldStr .= "      {$key}: {$value},\n";
        }
        $fieldStr .= "    }";

        return $fieldStr;
    }
}
