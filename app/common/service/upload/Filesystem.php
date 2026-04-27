<?php

declare(strict_types=1);

namespace app\common\service\upload;

use app\admin\service\UploadConfigService;
use think\Manager;
use think\helper\Arr;
use InvalidArgumentException;
use think\filesystem\Driver;
use think\helper\Str;

class Filesystem extends Manager
{
    /**
     * 驱动的命名空间
     */
    protected $namespace = __NAMESPACE__ . '\\driver\\';

    /**
     * 获取磁盘实例
     *
     * @param string|null $name
     * @return Driver
     */
    public function disk(?string $name = null): Driver
    {
        return $this->driver($name);
    }

    /**
     * 获取驱动类型
     *
     * @param string $name
     * @return string
     */
    protected function resolveType(string $name): string
    {
        return $this->getDiskConfig($name, 'type', 'local');
    }

    /**
     * 获取驱动配置
     *
     * @param string $name
     * @return array
     */
    protected function resolveConfig(string $name): array
    {
        return $this->getDiskConfig($name);
    }

    public function resolveClass(string $type): string
    {
        if ($this->namespace || false !== strpos($type, '\\')) {
            $class = false !== strpos($type, '\\') ? $type : $this->namespace . Str::studly($type) . 'Driver';

            if (class_exists($class)) {
                return $class;
            }
        }

        throw new InvalidArgumentException("Driver [$type] not supported.");
    }

    /**
     * 获取配置
     *
     * @param string|null $name
     * @param mixed $default
     * @return mixed
     */
    public function getConfig(?string $name = null, $default = null)
    {
        if (!is_null($name)) {
            return $this->app->config->get('filesystem.' . $name, $default);
        }

        return $this->app->config->get('filesystem');
    }

    /**
     * 获取磁盘配置
     *
     * @param string $disk
     * @param string|null $name
     * @param mixed $default
     * @return mixed
     */
    public function getDiskConfig($disk, $name = null, $default = null)
    {
        // 优先从数据库配置获取
        $config = UploadConfigService::getDriverConfig($disk);

        // 如果数据库没有配置，回退到文件配置
        if (empty($config)) {
            $config = $this->getConfig("disks.{$disk}");
        }

        if ($config) {
            return Arr::get($config, $name, $default);
        }

        throw new InvalidArgumentException("Disk [{$disk}] not found.");
    }

    /**
     * 获取默认驱动
     *
     * @return string|null
     */
    public function getDefaultDriver(): ?string
    {
        // 优先从数据库配置获取默认驱动
        return UploadConfigService::getDefaultDriver();
    }
}
