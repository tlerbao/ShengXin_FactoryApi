<?php

namespace app\common\service;

use think\facade\Log;

/**
 * 腾讯云 COS 服务类
 * 
 * 提供 COS 临时密钥生成、配置管理等功能
 */
class CosService
{
    /**
     * 获取临时密钥
     * 
     * @param array $options 额外选项
     * @return array
     * @throws \Exception
     */
    public function getTempCredentials(array $options = []): array
    {
        // 获取并验证配置
        $config = $this->getAndValidateConfig();

        // 直接生成新的临时密钥（移除缓存机制）
        return $this->generateCredentials($config, $options);
    }

    /**
     * 获取并验证 COS 配置
     * 
     * @return array
     * @throws \Exception
     */
    private function getAndValidateConfig(): array
    {
        $config = config('filesystem.disks.cos');

        if (empty($config)) {
            throw new \Exception('腾讯云 COS 配置未找到');
        }

        $requiredFields = ['secret_id', 'secret_key', 'bucket', 'region', 'app_id'];

        foreach ($requiredFields as $field) {
            if (empty($config[$field])) {
                throw new \Exception("腾讯云 COS 配置缺少必要字段: {$field}");
            }
        }

        return $config;
    }



    /**
     * 生成临时密钥
     * 
     * @param array $config
     * @param array $options
     * @return array
     * @throws \Exception
     */
    private function generateCredentials(array $config, array $options = []): array
    {
        // 检查 STS SDK
        if (!class_exists('\QCloud\COSSTS\Sts')) {
            throw new \Exception('请先安装腾讯云 STS SDK: composer require qcloud_sts/qcloud-sts-sdk');
        }

        try {
            $sts = new \QCloud\COSSTS\Sts();

            // 构建存储桶名称
            $bucketName = $config['bucket'] . '-' . $config['app_id'];

            // 配置临时密钥参数
            $tempConfig = [
                'url' => 'https://sts.tencentcloudapi.com/',
                'domain' => 'sts.tencentcloudapi.com',
                'endpoint' => 'tencentcloudapi.com',
                'proxy' => '',
                'secretId' => $config['secret_id'],
                'secretKey' => $config['secret_key'],
                'bucket' => $bucketName,
                'region' => $config['region'],
                'durationSeconds' => $this->getDuration($options),
                'allowPrefix' => $this->getAllowedPrefixes($options),
                'allowActions' => $this->getAllowedActions($options)
            ];

            // 获取临时密钥
            $tempKeys = $sts->getTempKeys($tempConfig);

            if (!isset($tempKeys['credentials'])) {
                throw new \Exception('临时密钥获取失败，响应格式异常');
            }

            // 构建返回数据
            return [
                'credentials' => [
                    'tmpSecretId' => $tempKeys['credentials']['tmpSecretId'],
                    'tmpSecretKey' => $tempKeys['credentials']['tmpSecretKey'],
                    'sessionToken' => $tempKeys['credentials']['sessionToken']
                ],
                'bucket' => $bucketName,
                'region' => $config['region'],
                'cdn' => $config['cdn'] ?? '',
                'startTime' => $tempKeys['startTime'],
                'expiredTime' => $tempKeys['expiredTime'],
                'policy' => $this->buildUploadPolicy($bucketName, $config['region'], $options)
            ];
        } catch (\Exception $e) {
            Log::error('COS临时密钥生成失败', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            throw new \Exception('临时密钥生成失败: ' . $e->getMessage());
        }
    }



    /**
     * 获取临时密钥有效期
     * 
     * @param array $options
     * @return int
     */
    private function getDuration(array $options = []): int
    {
        $duration = $options['duration'] ?? config('cos.temp_key_duration', 1800);
        $minDuration = config('cos.security.min_duration', 900);
        $maxDuration = config('cos.security.max_duration', 7200);

        return min(max($duration, $minDuration), $maxDuration);
    }

    /**
     * 获取允许的资源前缀
     * 
     * @param array $options
     * @return array
     */
    private function getAllowedPrefixes(array $options = []): array
    {
        if (isset($options['prefixes']) && is_array($options['prefixes'])) {
            return $options['prefixes'];
        }

        return config('cos.allowed_prefixes', ['*']);
    }

    /**
     * 获取允许的操作权限
     * 
     * @param array $options
     * @return array
     */
    private function getAllowedActions(array $options = []): array
    {
        if (isset($options['actions']) && is_array($options['actions'])) {
            return $options['actions'];
        }

        return [
            // 简单上传
            'name/cos:PutObject',
            'name/cos:PostObject',
            // 分片上传
            'name/cos:InitiateMultipartUpload',
            'name/cos:ListMultipartUploads',
            'name/cos:ListParts',
            'name/cos:UploadPart',
            'name/cos:CompleteMultipartUpload',
            // 删除对象
            'name/cos:DeleteObject',
            // 获取对象信息
            'name/cos:HeadObject',
            'name/cos:GetObject'
        ];
    }

    /**
     * 构建上传策略
     * 
     * @param string $bucket
     * @param string $region
     * @param array $options
     * @return array
     */
    private function buildUploadPolicy(string $bucket, string $region, array $options = []): array
    {
        $uploadPath = '';

        // 如果指定了自定义路径，优先使用自定义路径
        if (isset($options['path']) && !empty($options['path'])) {
            $uploadPath = trim($options['path'], '/') . '/';
        } elseif (config('cos.upload_policy.auto_path', true)) {
            // 否则使用自动生成的日期路径
            $uploadPath = date('Y-m-d') . '/';
        }

        // 添加调试日志
        Log::info('COS上传策略构建', [
            'options' => $options,
            'uploadPath' => $uploadPath,
            'auto_path' => config('cos.upload_policy.auto_path', true),
            'custom_path' => $options['path'] ?? null
        ]);

        return [
            'bucket' => $bucket,
            'region' => $region,
            'uploadPath' => $uploadPath,
            'maxFileSize' => config('cos.max_file_size', 100 * 1024 * 1024),
            'allowedExtensions' => config('cos.allowed_extensions', []),
            'filenameHash' => config('cos.upload_policy.filename_hash', true),
            'overwrite' => config('cos.upload_policy.overwrite', false),
            'expireTime' => time() + $this->getDuration($options)
        ];
    }

    /**
     * 验证上传文件
     * 
     * @param string $filename
     * @param int $filesize
     * @return bool
     * @throws \Exception
     */
    public function validateUpload(string $filename, int $filesize): bool
    {
        // 检查文件大小
        $maxSize = config('cos.max_file_size', 100 * 1024 * 1024);
        if ($filesize > $maxSize) {
            throw new \Exception('文件大小超过限制: ' . $this->formatBytes($maxSize));
        }

        // 检查文件扩展名
        $allowedExtensions = config('cos.allowed_extensions', []);
        if (!empty($allowedExtensions)) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (!in_array($extension, $allowedExtensions)) {
                throw new \Exception('不支持的文件类型: ' . $extension);
            }
        }

        return true;
    }

    /**
     * 格式化字节数
     * 
     * @param int $bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * 清除过期缓存
     * 
     * @return int 清除的数量
     */
    public function clearExpiredCache(): int
    {
        // 这里可以实现清除过期缓存的逻辑
        // 由于 ThinkPHP 的缓存系统会自动清理过期缓存，这里主要用于手动清理
        return 0;
    }
}
