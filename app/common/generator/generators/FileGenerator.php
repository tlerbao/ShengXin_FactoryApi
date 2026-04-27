<?php

namespace app\common\generator\generators;

use app\common\generator\exception\GeneratorException;

/**
 * 文件生成器
 * 负责处理文件生成和写入操作
 */
class FileGenerator
{
    /**
     * 生成单个文件
     *
     * @param array $fileInfo 文件信息
     * @param string $baseDir 基础目录
     * @param bool $backup 是否备份现有文件
     * @return bool
     * @throws GeneratorException
     */
    public function generateFile(array $fileInfo, string $baseDir = '', bool $backup = true): bool
    {
        $filePath = $fileInfo['path'];
        $content = $fileInfo['content'];

        // 如果提供了基础目录，拼接路径
        if (!empty($baseDir)) {
            $filePath = $baseDir . '/' . ltrim($filePath, '/');
        }

        // 确保目录存在
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new GeneratorException("无法创建目录: {$dir}");
            }
        }

        // 备份现有文件
        if ($backup && file_exists($filePath)) {
            $backupPath = $filePath . '.backup.' . date('YmdHis');
            if (!copy($filePath, $backupPath)) {
                throw new GeneratorException("无法备份文件: {$filePath}");
            }
        }

        // 写入文件
        $result = file_put_contents($filePath, $content);
        if ($result === false) {
            throw new GeneratorException("文件写入失败: {$filePath}");
        }

        return true;
    }

    /**
     * 批量生成文件
     *
     * @param array $files 文件信息数组
     * @param string $baseDir 基础目录
     * @param bool $backup 是否备份现有文件
     * @return array 生成结果
     */
    public function generateFiles(array $files, string $baseDir = '', bool $backup = true): array
    {
        $results = [];

        foreach ($files as $file) {
            try {
                $success = $this->generateFile($file, $baseDir, $backup);
                $results[] = [
                    'name' => $file['name'],
                    'path' => $file['path'],
                    'success' => $success,
                    'error' => null,
                ];
            } catch (GeneratorException $e) {
                $results[] = [
                    'name' => $file['name'],
                    'path' => $file['path'],
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * 创建ZIP文件
     *
     * @param string $sourceDir 源目录
     * @param string $zipFile ZIP文件路径
     * @return bool
     * @throws GeneratorException
     */
    public function createZip(string $sourceDir, string $zipFile): bool
    {
        $zip = new \ZipArchive();

        if ($zip->open($zipFile, \ZipArchive::CREATE) !== true) {
            throw new GeneratorException("无法创建ZIP文件: {$zipFile}");
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relativePath = str_replace($sourceDir, '', $file->getPathname());
                $relativePath = ltrim($relativePath, '/');
                $zip->addFile($file->getPathname(), $relativePath);
            }
        }

        $zip->close();
        return true;
    }

    /**
     * 创建目录结构
     *
     * @param string $baseDir 基础目录
     * @param array $dirs 目录列表
     * @return bool
     */
    public function createDirectories(string $baseDir, array $dirs): bool
    {
        foreach ($dirs as $dir) {
            $fullPath = $baseDir . '/' . ltrim($dir, '/');
            if (!is_dir($fullPath)) {
                if (!mkdir($fullPath, 0755, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * 验证文件路径安全性
     *
     * @param string $filePath 文件路径
     * @return bool
     */
    public function validateFilePath(string $filePath): bool
    {
        // 防止目录遍历攻击
        if (strpos($filePath, '..') !== false) {
            return false;
        }

        // 检查文件扩展名是否安全
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $allowedExtensions = ['php', 'vue', 'ts', 'js', 'css', 'html', 'json'];

        if (!empty($extension) && !in_array($extension, $allowedExtensions)) {
            return false;
        }

        return true;
    }

    /**
     * 检查文件是否已存在
     *
     * @param string $filePath 文件路径
     * @param string $baseDir 基础目录
     * @return bool
     */
    public function fileExists(string $filePath, string $baseDir = ''): bool
    {
        $fullPath = !empty($baseDir) ? $baseDir . '/' . ltrim($filePath, '/') : $filePath;
        return file_exists($fullPath);
    }

    /**
     * 获取文件内容
     *
     * @param string $filePath 文件路径
     * @param string $baseDir 基础目录
     * @return string|null
     */
    public function getFileContent(string $filePath, string $baseDir = ''): ?string
    {
        $fullPath = !empty($baseDir) ? $baseDir . '/' . ltrim($filePath, '/') : $filePath;

        if (!file_exists($fullPath)) {
            return null;
        }

        return file_get_contents($fullPath);
    }

    /**
     * 删除文件
     *
     * @param string $filePath 文件路径
     * @param string $baseDir 基础目录
     * @return bool
     */
    public function deleteFile(string $filePath, string $baseDir = ''): bool
    {
        $fullPath = !empty($baseDir) ? $baseDir . '/' . ltrim($filePath, '/') : $filePath;
        return file_exists($fullPath) && unlink($fullPath);
    }

    /**
     * 递归删除目录
     *
     * @param string $dir 目录路径
     * @return bool
     */
    public function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        return rmdir($dir);
    }
}
