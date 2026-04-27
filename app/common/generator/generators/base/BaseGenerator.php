<?php

namespace app\common\generator\generators\base;

use app\common\generator\interfaces\CodeGeneratorInterface;
use app\common\generator\interfaces\TemplateRendererInterface;
use app\common\generator\config\GeneratorConfig;
use app\common\generator\exception\GeneratorException;

/**
 * 基础代码生成器抽象类
 * 实现了代码生成器的通用功能
 */
abstract class BaseGenerator implements CodeGeneratorInterface
{
    /**
     * 生成器类型
     */
    protected string $type;

    /**
     * 生成器描述
     */
    protected string $description;

    /**
     * 配置对象
     */
    protected GeneratorConfig $config;

    /**
     * 模板渲染器
     */
    protected TemplateRendererInterface $templateRenderer;

    /**
     * 构造函数
     *
     * @param GeneratorConfig $config 配置对象
     * @param TemplateRendererInterface $templateRenderer 模板渲染器
     */
    public function __construct(
        GeneratorConfig $config,
        TemplateRendererInterface $templateRenderer
    ) {
        $this->config = $config;
        $this->templateRenderer = $templateRenderer;
    }

    /**
     * 生成代码文件
     *
     * @param array $table 表信息
     * @return array 生成的文件信息
     * @throws GeneratorException
     */
    public function generate(array $table): array
    {
        // 验证表信息
        if (!$this->validate($table)) {
            throw GeneratorException::validationFailed("表信息验证失败");
        }

        // 生成文件内容
        $content = $this->generateContent($table);

        // 获取文件路径
        $filePath = $this->getDefaultPath($table);

        return [
            'name' => $this->getFileName($table),
            'path' => $filePath,
            'content' => $content,
            'language' => $this->getLanguage(),
            'type' => $this->getType(),
        ];
    }

    /**
     * 获取生成器类型
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * 获取生成器描述
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * 验证表信息是否满足生成条件
     *
     * @param array $table 表信息
     * @return bool
     */
    public function validate(array $table): bool
    {
        // 基础验证：检查必需的字段
        $requiredFields = ['table_name', 'class_name', 'module_name'];

        foreach ($requiredFields as $field) {
            if (empty($table[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    abstract public function getDefaultPath(array $table): string;

    /**
     * 生成文件内容
     *
     * @param array $table 表信息
     * @return string
     */
    abstract protected function generateContent(array $table): string;

    /**
     * 获取文件名
     *
     * @param array $table 表信息
     * @return string
     */
    abstract protected function getFileName(array $table): string;

    /**
     * 获取文件语言类型
     *
     * @return string
     */
    abstract protected function getLanguage(): string;

    /**
     * 渲染模板
     *
     * @param string $templatePath 模板路径
     * @param array $variables 模板变量
     * @return string
     */
    protected function renderTemplate(string $templatePath, array $variables): string
    {
        $template = $this->templateRenderer->loadTemplate($templatePath);
        return $this->templateRenderer->render($template, $variables);
    }

    /**
     * 准备模板变量
     *
     * @param array $table 表信息
     * @return array
     */
    protected function prepareTemplateVars(array $table): array
    {
        // 将关联数据转换为数组
        $columns = is_object($table['columns']) ? $table['columns']->toArray() : $table['columns'];
        $relations = is_object($table['relations']) ? $table['relations']->toArray() : ($table['relations'] ?? []);

        // 构建模板变量
        $vars = [
            'table' => $table,
            'className' => $table['class_name'],
            'tableName' => $table['table_name'],
            'tableComment' => $table['table_comment'] ?? '',
            'moduleName' => $table['module_name'],
            'lowerClassName' => strtolower($table['class_name']),
            'columns' => $columns,
            'relations' => $relations,
            'listColumns' => array_filter($columns, fn($col) => $col['is_list'] ?? false),
            'formColumns' => array_filter($columns, fn($col) => $col['is_form'] ?? false),
            'searchColumns' => array_filter($columns, fn($col) => $col['is_search'] ?? false),
            'nameField' => $this->getNameField($columns),
        ];

        return $vars;
    }

    /**
     * 获取名称字段（用于操作按钮的显示）
     *
     * @param array $columns 字段列表
     * @return string
     */
    protected function getNameField(array $columns): string
    {
        $nameFields = ['name', 'title', 'username', 'brand_name', 'department_name'];

        foreach ($nameFields as $field) {
            foreach ($columns as $column) {
                if (($column['column_name'] ?? '') === $field) {
                    return $field;
                }
            }
        }

        // 如果没找到，返回第一个非ID字段
        foreach ($columns as $column) {
            if (($column['column_name'] ?? '') !== 'id' && ($column['is_list'] ?? false)) {
                return $column['column_name'];
            }
        }

        return 'id';
    }

    /**
     * 获取字段标签
     *
     * @param array $column 字段信息
     * @return string
     */
    protected function getFieldLabel(array $column): string
    {
        return $column['field_label'] ?? $column['column_name'] ?? '';
    }

    /**
     * 检查字段是否必填
     *
     * @param array $column 字段信息
     * @return bool
     */
    protected function isFieldRequired(array $column): bool
    {
        return $column['is_required'] ?? false;
    }

    /**
     * 获取字段的表单组件类型
     *
     * @param array $column 字段信息
     * @return string
     */
    protected function getFormComponent(array $column): string
    {
        $component = $column['form_component'] ?? 'Input';
        return $this->config->getFormComponent($component);
    }
}
