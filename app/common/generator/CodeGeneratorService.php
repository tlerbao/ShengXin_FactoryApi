<?php

namespace app\common\generator;

use app\common\generator\manager\CodeGeneratorManager;
use app\common\generator\template\TemplateRenderer;
use app\common\generator\config\GeneratorConfig;

/**
 * 代码生成器服务
 * 提供便捷的代码生成器服务访问
 */
class CodeGeneratorService
{
    /**
     * 模板目录
     */
    private static string $templateDir = '';

    /**
     * 输出目录
     */
    private static string $outputDir = '';

    /**
     * 管理器实例
     */
    private static ?CodeGeneratorManager $manager = null;

    /**
     * 初始化服务
     *
     * @param array $config 配置数组
     * @return void
     */
    public static function init(array $config = []): void
    {
        // 设置默认配置
        $defaultConfig = [
            'template_dir' => self::$templateDir ?: app_path() . 'admin/templates/generator/',
            'output_dir' => self::$outputDir ?: '',
            'backup_enabled' => true,
        ];

        $finalConfig = array_merge($defaultConfig, $config);

        // 创建配置对象
        $configObj = new GeneratorConfig($finalConfig);

        // 创建模板渲染器
        $templateRenderer = new TemplateRenderer($configObj->getTemplateDir());

        // 创建管理器
        self::$manager = new CodeGeneratorManager($configObj, $templateRenderer);
    }

    /**
     * 获取管理器实例
     *
     * @return CodeGeneratorManager
     */
    public static function getManager(): CodeGeneratorManager
    {
        if (self::$manager === null) {
            self::init();
        }

        return self::$manager;
    }

    /**
     * 设置模板目录
     *
     * @param string $templateDir 模板目录
     * @return void
     */
    public static function setTemplateDir(string $templateDir): void
    {
        self::$templateDir = $templateDir;

        if (self::$manager !== null) {
            $config = self::$manager->getConfig();
            $config->setTemplateDir($templateDir);
            $templateRenderer = new TemplateRenderer($templateDir);
            self::$manager->reloadConfig($config, $templateRenderer);
        }
    }

    /**
     * 设置输出目录
     *
     * @param string $outputDir 输出目录
     * @return void
     */
    public static function setOutputDir(string $outputDir): void
    {
        self::$outputDir = $outputDir;

        if (self::$manager !== null) {
            $config = self::$manager->getConfig();
            $config->setOutputDir($outputDir);
        }
    }

    /**
     * 生成预览代码
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组
     * @return array 生成的文件信息
     */
    public static function preview(array $table, array $types = []): array
    {
        return self::getManager()->preview($table, $types);
    }

    /**
     * 生成代码到项目
     *
     * @param array $table 表信息
     * @param string $outputDir 输出目录
     * @param array $types 生成器类型数组
     * @param bool $backup 是否备份
     * @return array 生成结果
     */
    public static function generate(array $table, string $outputDir = '', array $types = [], bool $backup = true): array
    {
        return self::getManager()->generate($table, $outputDir, $types, $backup);
    }

    /**
     * 下载生成的代码
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组
     * @return array 下载信息
     */
    public static function download(array $table, array $types = []): array
    {
        return self::getManager()->download($table, $types);
    }

    /**
     * 获取支持的生成器类型
     *
     * @return array
     */
    public static function getSupportedTypes(): array
    {
        return self::getManager()->getSupportedTypes();
    }

    /**
     * 获取启用的生成器类型
     *
     * @return array
     */
    public static function getEnabledTypes(): array
    {
        return self::getManager()->getEnabledTypes();
    }

    /**
     * 重新初始化服务
     *
     * @param array $config 配置数组
     * @return void
     */
    public static function reinitialize(array $config = []): void
    {
        self::$manager = null;
        self::init($config);
    }
}
