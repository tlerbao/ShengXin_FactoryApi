<?php

namespace app\common\enums;

/**
 * 系统配置分组
 * 自动生成于 2025-01-27 10:00:00
 */
enum SystemConfigGroup
{
    case SYSTEM_CONFIG_GROUP = '1';
    case UPLOAD_CONFIG_GROUP = '2';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match ($this) {
            self::SYSTEM_CONFIG_GROUP => '系统配置',
            self::UPLOAD_CONFIG_GROUP => '上传配置',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match ($this) {
            self::SYSTEM_CONFIG_GROUP => '1',
            self::UPLOAD_CONFIG_GROUP => '2',
        };
    }

    /**
     * 断言枚举值是否有效
     * @param string $value
     * @return bool
     */
    public function assert(string $value): bool
    {
        return $this->value === $value;
    }
}
