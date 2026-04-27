<?php

namespace app\admin\service;

use app\admin\entity\system\Config;

/**
 * 存储配置服务
 */
class UploadConfigService
{
    /**
     * 支持的驱动类型
     */
    const SUPPORTED_DRIVERS = ['cos', 'qiniu', 'local', 'oss'];

    /**
     * 获取默认存储驱动
     */
    public static function getDefaultDriver(): string
    {
        return Config::get('default_upload_driver', config('filesystem.default', 'local'));
    }

    /**
     * 获取驱动配置（实时从数据库读取）
     */
    public static function getDriverConfig(string $driver, ?string $instance = null): array
    {
        // 直接从数据库获取配置
        $config = self::buildDriverConfigFromDatabase($driver, $instance);

        // 如果数据库中没有配置，回退到文件配置
        if (empty($config)) {
            $config = self::getFileConfig($driver);
        }

        return $config;
    }

    /**
     * 从数据库构建驱动配置（基于命名规则）
     */
    protected static function buildDriverConfigFromDatabase(string $driver, ?string $instance): array
    {
        // 检查是否为支持的驱动
        if (!in_array($driver, self::SUPPORTED_DRIVERS)) {
            return [];
        }

        // 如果指定了实例，使用实例配置；否则使用驱动名作为实例
        $instanceName = $instance ?: $driver;
        $instanceConfig = Config::getInstanceConfig($instanceName);

        if (empty($instanceConfig)) {
            return [];
        }

        // 基于命名规则构建配置
        $config = ['type' => $driver];
        $prefix = $driver . '_';

        foreach ($instanceConfig as $key => $value) {
            // 如果 key 以驱动前缀开头，去掉前缀作为配置键
            if (strpos($key, $prefix) === 0) {
                $configKey = substr($key, strlen($prefix));
                $config[$configKey] = $value;
            }
        }

        return $config;
    }

    /**
     * 获取文件配置（回退方案）
     */
    protected static function getFileConfig(string $driver): array
    {
        return config("filesystem.disks.{$driver}", []);
    }

    /**
     * 获取所有可用的驱动实例
     */
    public static function getAvailableDrivers(): array
    {
        $drivers = [];

        // 从数据库获取所有存储相关的实例配置
        $configs = app(\app\admin\entity\system\Config::class)
            ->where('group', 'upload')
            ->where('instance', '<>', '')
            ->field('instance')
            ->group('instance')
            ->select();

        foreach ($configs as $config) {
            $instance = $config->instance;

            // 直接使用实例名作为驱动类型（因为实例名就是驱动名）
            if (in_array($instance, self::SUPPORTED_DRIVERS)) {
                $drivers[$instance] = [
                    'type' => $instance,
                    'instance' => $instance,
                    'config' => self::getDriverConfig($instance, $instance)
                ];
            }
        }

        // 添加文件配置的驱动
        $fileDrivers = config('filesystem.disks', []);
        foreach ($fileDrivers as $name => $config) {
            if (!isset($drivers[$name])) {
                $drivers[$name] = [
                    'type' => $config['type'] ?? $name,
                    'instance' => $name,
                    'config' => $config
                ];
            }
        }

        return $drivers;
    }

    /**
     * 从实例名推断驱动类型
     */
    protected static function getDriverTypeFromInstance(string $instance): ?string
    {
        // 直接检查实例名是否为支持的驱动类型
        return in_array($instance, self::SUPPORTED_DRIVERS) ? $instance : null;
    }
}
