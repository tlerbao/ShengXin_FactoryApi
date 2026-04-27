<?php

namespace app\common\generator\manager;

use app\common\generator\factory\CodeGeneratorFactory;
use app\common\generator\generators\FileGenerator;
use app\common\generator\interfaces\TemplateRendererInterface;
use app\common\generator\config\GeneratorConfig;
use app\common\generator\exception\GeneratorException;

/**
 * 代码生成管理器
 * 门面模式，提供统一的代码生成接口
 */
class CodeGeneratorManager
{
    /**
     * 生成器工厂
     */
    private CodeGeneratorFactory $factory;

    /**
     * 文件生成器
     */
    private FileGenerator $fileGenerator;

    /**
     * 配置对象
     */
    private GeneratorConfig $config;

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
        $this->factory = new CodeGeneratorFactory($config, $templateRenderer);
        $this->fileGenerator = new FileGenerator();
    }

    /**
     * 生成预览代码
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组，默认为启用的类型
     * @return array 生成的文件信息
     * @throws GeneratorException
     */
    public function preview(array $table, array $types = []): array
    {
        $this->validateTable($table);

        return $this->factory->generateMultiple($table, $types);
    }

    /**
     * 生成并写入文件到项目
     *
     * @param array $table 表信息
     * @param string $outputDir 输出目录
     * @param array $types 生成器类型数组，默认为启用的类型
     * @param bool $backup 是否备份现有文件
     * @return array 生成结果
     * @throws GeneratorException
     */
    public function generate(array $table, string $outputDir = '', array $types = [], bool $backup = true): array
    {
        $this->validateTable($table);

        // 生成文件内容
        $files = $this->factory->generateMultiple($table, $types);

        // 过滤出成功的文件
        $successfulFiles = array_filter($files, function ($file) {
            return !isset($file['error']) || empty($file['error']);
        });

        if (empty($successfulFiles)) {
            throw new GeneratorException('没有成功生成的文件');
        }

        // 写入文件
        $results = $this->fileGenerator->generateFiles($successfulFiles, $outputDir, $backup);

        return [
            'files' => $results,
            'total' => count($files),
            'successful' => count($successfulFiles),
            'failed' => count($files) - count($successfulFiles),
        ];
    }

    /**
     * 下载生成的代码
     *
     * @param array $table 表信息
     * @param array $types 生成器类型数组，默认为启用的类型
     * @return array 包含下载URL的信息
     * @throws GeneratorException
     */
    public function download(array $table, array $types = []): array
    {
        $this->validateTable($table);

        // 生成临时目录
        $tempDir = $this->createTempDirectory($table);
        $zipFile = $tempDir . '../' . strtolower($table['class_name']) . '_code_' . date('YmdHis') . '.zip';

        try {
            // 生成文件
            $files = $this->factory->generateMultiple($table, $types);

            // 过滤出成功的文件
            $successfulFiles = array_filter($files, function ($file) {
                return !isset($file['error']) || empty($file['error']);
            });

            if (empty($successfulFiles)) {
                throw new GeneratorException('没有成功生成的文件');
            }

            // 创建目录结构
            $this->createDirectoryStructure($tempDir, $table);

            // 写入文件到临时目录
            $this->fileGenerator->generateFiles($successfulFiles, $tempDir, false);

            // 创建ZIP文件
            $this->fileGenerator->createZip($tempDir, $zipFile);

            // 清理临时目录
            $this->fileGenerator->deleteDirectory($tempDir);

            // 生成下载URL
            $downloadUrl = $this->generateDownloadUrl(basename($zipFile));

            return [
                'download_url' => $downloadUrl,
                'zip_file' => $zipFile,
                'files_count' => count($successfulFiles),
            ];
        } catch (\Exception $e) {
            // 清理临时文件
            if (file_exists($zipFile)) {
                unlink($zipFile);
            }
            if (is_dir($tempDir)) {
                $this->fileGenerator->deleteDirectory($tempDir);
            }
            throw new GeneratorException('下载失败：' . $e->getMessage());
        }
    }

    /**
     * 验证表信息
     *
     * @param array $table 表信息
     * @throws GeneratorException
     */
    private function validateTable(array $table): void
    {
        if (empty($table)) {
            throw new GeneratorException('表信息不能为空');
        }

        $requiredFields = ['table_name', 'class_name', 'module_name'];
        foreach ($requiredFields as $field) {
            if (empty($table[$field])) {
                throw new GeneratorException("表信息缺少必需字段: {$field}");
            }
        }

        // 验证生成器类型
        $validationResults = $this->factory->validateForGenerators($table);
        $invalidGenerators = array_filter($validationResults, function ($result) {
            return !$result['valid'];
        });

        if (!empty($invalidGenerators)) {
            $errors = array_map(function ($type, $result) {
                return "{$type}: {$result['error']}";
            }, array_keys($invalidGenerators), $invalidGenerators);

            throw new GeneratorException('表信息验证失败: ' . implode(', ', $errors));
        }
    }

    /**
     * 创建临时目录
     *
     * @param array $table 表信息
     * @return string 临时目录路径
     */
    private function createTempDirectory(array $table): string
    {
        $tempBase = runtime_path() . 'generator/';
        if (!is_dir($tempBase)) {
            mkdir($tempBase, 0755, true);
        }

        $tempDir = $tempBase . date('YmdHis') . '_' . $table['class_name'] . '/';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        return $tempDir;
    }

    /**
     * 创建目录结构
     *
     * @param string $baseDir 基础目录
     * @param array $table 表信息
     * @return void
     */
    private function createDirectoryStructure(string $baseDir, array $table): void
    {
        $dirs = [
            'app/admin/controller/' . $table['module_name'],
            'app/admin/entity/' . $table['module_name'],
            'app/common/model',
            'apps/web-ele/src/views/' . $table['module_name'] . '/' . strtolower($table['class_name']) . '/modules',
        ];

        $this->fileGenerator->createDirectories($baseDir, $dirs);
    }

    /**
     * 生成下载URL
     *
     * @param string $filename 文件名
     * @return string 下载URL
     */
    private function generateDownloadUrl(string $filename): string
    {
        // 这里可以根据实际需求生成下载URL
        // 例如通过配置的静态文件服务或者API端点
        return request()->domain() . '/static/generator/' . $filename;
    }

    /**
     * 获取支持的生成器类型
     *
     * @return array
     */
    public function getSupportedTypes(): array
    {
        return $this->factory->getSupportedTypes();
    }

    /**
     * 获取启用的生成器类型
     *
     * @return array
     */
    public function getEnabledTypes(): array
    {
        return $this->factory->getEnabledTypes();
    }

    /**
     * 获取生成器工厂
     *
     * @return CodeGeneratorFactory
     */
    public function getFactory(): CodeGeneratorFactory
    {
        return $this->factory;
    }

    /**
     * 获取文件生成器
     *
     * @return FileGenerator
     */
    public function getFileGenerator(): FileGenerator
    {
        return $this->fileGenerator;
    }

    /**
     * 获取配置
     *
     * @return GeneratorConfig
     */
    public function getConfig(): GeneratorConfig
    {
        return $this->config;
    }

    /**
     * 重新加载配置
     *
     * @param GeneratorConfig $config 新配置
     * @param TemplateRendererInterface $templateRenderer 模板渲染器
     * @return void
     */
    public function reloadConfig(GeneratorConfig $config, TemplateRendererInterface $templateRenderer): void
    {
        $this->config = $config;
        $this->factory = new CodeGeneratorFactory($config, $templateRenderer);
    }
}
