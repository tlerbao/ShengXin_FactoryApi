<?php

namespace app\common\generator\config;

/**
 * 代码生成器配置管理类
 */
class GeneratorConfig
{
    /**
     * 默认配置
     */
    private const DEFAULT_CONFIG = [
        'template_dir' => '',
        'output_dir' => '',
        'backup_enabled' => true,
        'file_permissions' => 0755,
        'generators' => [
            'controller' => [
                'enabled' => true,
                'namespace' => 'app\\admin\\controller\\{module}',
                'extends' => 'AdminController',
                'traits' => ['Resource'],
            ],
            'entity' => [
                'enabled' => true,
                'namespace' => 'app\\admin\\entity\\{module}',
                'extends' => 'AndyEntity',
            ],
            'model' => [
                'enabled' => true,
                'namespace' => 'app\\common\\model',
                'extends' => 'AndyModel',
            ],
            'vue_list' => [
                'enabled' => true,
                'template' => 'vue/list.tpl',
            ],
            'vue_form' => [
                'enabled' => true,
                'template' => 'vue/form.tpl',
            ],
            'vue_data' => [
                'enabled' => true,
                'template' => 'vue/data.tpl',
            ],
        ],
        'form_components' => [
            'Input' => 'Input',
            'InputNumber' => 'InputNumber',
            'Select' => 'Select',
            'RadioGroup' => 'RadioGroup',
            'Textarea' => 'Textarea',
            'DatePicker' => 'DatePicker',
            'TimePicker' => 'TimePicker',
            'Switch' => 'Switch',
            'Checkbox' => 'Checkbox',
            'Upload' => 'Upload',
        ],
    ];

    /**
     * 配置数据
     */
    private array $config;

    /**
     * 构造函数
     *
     * @param array $config 自定义配置
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(self::DEFAULT_CONFIG, $config);
    }

    /**
     * 获取配置值
     *
     * @param string $key 配置键
     * @param mixed $default 默认值
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * 设置配置值
     *
     * @param string $key 配置键
     * @param mixed $value 配置值
     * @return void
     */
    public function set(string $key, $value): void
    {
        $this->config[$key] = $value;
    }

    /**
     * 获取所有配置
     *
     * @return array
     */
    public function getAll(): array
    {
        return $this->config;
    }

    /**
     * 检查生成器是否启用
     *
     * @param string $generatorType 生成器类型
     * @return bool
     */
    public function isGeneratorEnabled(string $generatorType): bool
    {
        return $this->config['generators'][$generatorType]['enabled'] ?? false;
    }

    /**
     * 获取生成器配置
     *
     * @param string $generatorType 生成器类型
     * @return array
     */
    public function getGeneratorConfig(string $generatorType): array
    {
        return $this->config['generators'][$generatorType] ?? [];
    }

    /**
     * 获取模板目录
     *
     * @return string
     */
    public function getTemplateDir(): string
    {
        return $this->config['template_dir'];
    }

    /**
     * 设置模板目录
     *
     * @param string $templateDir 模板目录
     * @return void
     */
    public function setTemplateDir(string $templateDir): void
    {
        $this->config['template_dir'] = $templateDir;
    }

    /**
     * 获取输出目录
     *
     * @return string
     */
    public function getOutputDir(): string
    {
        return $this->config['output_dir'];
    }

    /**
     * 设置输出目录
     *
     * @param string $outputDir 输出目录
     * @return void
     */
    public function setOutputDir(string $outputDir): void
    {
        $this->config['output_dir'] = $outputDir;
    }

    /**
     * 检查是否启用备份
     *
     * @return bool
     */
    public function isBackupEnabled(): bool
    {
        return $this->config['backup_enabled'];
    }

    /**
     * 获取表单组件映射
     *
     * @param string $component 组件名称
     * @return string
     */
    public function getFormComponent(string $component): string
    {
        return $this->config['form_components'][$component] ?? $component;
    }

    /**
     * 从配置文件加载配置
     *
     * @param string $configFile 配置文件路径
     * @return static
     */
    public static function loadFromFile(string $configFile): self
    {
        if (!file_exists($configFile)) {
            return new self();
        }

        $config = include $configFile;
        return new self(is_array($config) ? $config : []);
    }
}
