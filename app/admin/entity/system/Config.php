<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;
use think\facade\Cache;
use app\admin\entity\system\DictData as DictDataEntity;

class Config extends AndyEntity
{
    /**
     * 缓存前缀
     */
    const CACHE_PREFIX = 'system_config:';
    const INSTANCE_CACHE_PREFIX = 'system_config:instance:';

    /**
     * 获取单个配置值
     */
    public static function get(string $key, $default = null)
    {
        $cacheKey = self::CACHE_PREFIX . 'all';
        $configs = Cache::get($cacheKey);

        if ($configs === null) {
            self::refreshCache();
            $configs = Cache::get($cacheKey, []);
        }

        return $configs[$key] ?? $default;
    }

    /**
     * 获取实例配置
     */
    public static function getInstanceConfig(string $instance): array
    {
        $cacheKey = self::INSTANCE_CACHE_PREFIX . $instance;
        $config = Cache::get($cacheKey);

        if ($config === null) {
            self::refreshCache();
            $config = Cache::get($cacheKey, []);
        }

        return $config;
    }

    /**
     * 获取分组配置（用于前端渲染）
     */
    public function getGroupConfigs(string $group): array
    {
        return $this->order(['sort' => 'asc', 'id' => 'asc'])
            ->where('group', $group)
            ->select()
            ->toArray();
    }

    /**
     * 批量保存配置
     */
    public function saveConfigs(array $configs): bool
    {
        $this->startTrans();

        try {
            foreach ($configs as $key => $value) {
                $config = $this->where('key', $key)->find();
                if ($config) {
                    $config->value = $value;
                    $config->save();
                }
            }

            $this->commit();

            // 刷新缓存
            self::refreshCache();

            return true;
        } catch (\Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * 刷新缓存
     */
    public static function refreshCache(): void
    {
        $entity = new self();

        // 清除所有相关缓存
        Cache::tag('system_config')->clear();

        // 重新缓存所有配置
        $allConfigs = [];
        $instanceConfigs = [];

        $configs = $entity->select();
        foreach ($configs as $config) {
            $allConfigs[$config->key] = $config->value;

            // 如果有实例标识，加入实例配置
            if (!empty($config->instance)) {
                if (!isset($instanceConfigs[$config->instance])) {
                    $instanceConfigs[$config->instance] = [];
                }
                $instanceConfigs[$config->instance][$config->key] = $config->value;
            }
        }

        // 缓存所有配置
        Cache::tag('system_config')->set(self::CACHE_PREFIX . 'all', $allConfigs, 3600);

        // 缓存实例配置
        foreach ($instanceConfigs as $instance => $config) {
            Cache::tag('system_config')->set(self::INSTANCE_CACHE_PREFIX . $instance, $config, 3600);
        }
    }

    /**
     * 获取所有配置分组
     */
    public function getGroups(): array
    {
        return DictDataEntity::getDictData('system_config_group');
    }

    public function getConfigOptions(string $option)
    {
        $options = $this->where('key', $option)->value('options');
        return $options ? json_decode($options, true) : [];
    }
}
