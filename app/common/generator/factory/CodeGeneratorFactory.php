<?php

namespace app\common\generator\factory;

use app\common\generator\interfaces\CodeGeneratorInterface;
use app\common\generator\interfaces\TemplateRendererInterface;
use app\common\generator\config\GeneratorConfig;
use app\common\generator\exception\GeneratorException;
use app\common\generator\generators\php\ControllerGenerator;
use app\common\generator\generators\php\EntityGenerator;
use app\common\generator\generators\php\ModelGenerator;
use app\common\generator\generators\vue\VueListGenerator;
use app\common\generator\generators\vue\VueFormGenerator;
use app\common\generator\generators\vue\VueDataGenerator;

/**
 * 代码生成器工厂
 * 负责创建和管理各种代码生成器实例
 */
class CodeGeneratorFactory
{
    /**
     * 模板渲染器
     */
    private TemplateRendererInterface $templateRenderer;

    /**
     * 配置对象
     */
    private GeneratorConfig $config;

    /**
     * 生成器实例缓存
     */
    private array $generators = [];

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
     * 创建代码生成器实例
     *
     * @param string $type 生成器类型
     * @return CodeGeneratorInterface
     * @throws GeneratorException
     */
    public function createGenerator(string $type): CodeGeneratorInterface
    {
        // 检查缓存
        if (isset($this->generators[$type])) {
            return $this->generators[$type];
        }

        // 创建生成器实例
        $generator = $this->instantiateGenerator($type);

        // 缓存实例
        $this->generators[$type] = $generator;

        return $generator;
    }

    /**
     * 实例化生成器
     *
     * @param string $type 生成器类型
     * @return CodeGeneratorInterface
     * @throws GeneratorException
     */
    private function instantiateGenerator(string $type): CodeGeneratorInterface
    {
        switch ($type) {
            case 'controller':
                return new ControllerGenerator($this->config, $this->templateRenderer);

            case 'entity':
                return new EntityGenerator($this->config, $this->templateRenderer);

            case 'model':
                return new ModelGenerator($this->config, $this->templateRenderer);

            case 'vue_list':
                return new VueListGenerator($this->config, $this->templateRenderer);

            case 'vue_form':
                return new VueFormGenerator($this->config, $this->templateRenderer);

            case 'vue_data':
                return new VueDataGenerator($this->config, $this->templateRenderer);

            default:
                throw GeneratorException::unsupportedGeneratorType($type);
        }
    }

    /**
     * 创建多个生成器实例
     *
     * @param array $types 生成器类型数组
     * @return CodeGeneratorInterface[]
     */
    public function createGenerators(array $types): array
    {
        $generators = [];

        foreach ($types as $type) {
            $generators[$type] = $this->createGenerator($type);
        }

        return $generators;
    }

    /**
     * 获取所有支持的生成器类型
     *
     * @return array
     */
    public function getSupportedTypes(): array
    {
        return [
            'controller',
            'entity',
            'model',
            'vue_list',
            'vue_form',
            'vue_data',
        ];
    }

    /**
     * 获取启用的生成器类型
     *
     * @return array
     */
    public function getEnabledTypes(): array
    {
        $enabledTypes = [];

        foreach ($this->getSupportedTypes() as $type) {
            if ($this->config->isGeneratorEnabled($type)) {
                $enabledTypes[] = $type;
            }
        }

        return $enabledTypes;
    }

    /**
     * 检查生成器类型是否支持
     *
     * @param string $type 生成器类型
     * @return bool
     */
    public function isTypeSupported(string $type): bool
    {
        return in_array($type, $this->getSupportedTypes());
    }

    /**
     * 清除生成器缓存
     *
     * @return void
     */
    public function clearCache(): void
    {
        $this->generators = [];
    }

    /**
     * 获取生成器描述
     *
     * @param string $type 生成器类型
     * @return string
     */
    public function getGeneratorDescription(string $type): string
    {
        $generator = $this->createGenerator($type);
        return $generator->getDescription();
    }

    /**
     * 批量生成代码
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组，默认为启用的类型
     * @return array 生成的文件信息
     */
    public function generateMultiple(array $table, array $types = []): array
    {
        if (empty($types)) {
            $types = $this->getEnabledTypes();
        }

        $files = [];

        foreach ($types as $type) {
            try {
                $generator = $this->createGenerator($type);
                $file = $generator->generate($table);
                $files[] = $file;
            } catch (GeneratorException $e) {
                // 记录错误但不中断整个生成过程
                $files[] = [
                    'name' => "{$type} 生成失败",
                    'path' => '',
                    'content' => '',
                    'language' => '',
                    'type' => $type,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $files;
    }

    /**
     * 验证表信息对所有生成器
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组，默认为所有支持的类型
     * @return array 验证结果
     */
    public function validateForGenerators(array $table, array $types = []): array
    {
        if (empty($types)) {
            $types = $this->getSupportedTypes();
        }

        $results = [];

        foreach ($types as $type) {
            try {
                $generator = $this->createGenerator($type);
                $isValid = $generator->validate($table);
                $results[$type] = [
                    'valid' => $isValid,
                    'error' => null,
                ];
            } catch (GeneratorException $e) {
                $results[$type] = [
                    'valid' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * 获取模板渲染器
     *
     * @return TemplateRendererInterface
     */
    public function getTemplateRenderer(): TemplateRendererInterface
    {
        return $this->templateRenderer;
    }
}
