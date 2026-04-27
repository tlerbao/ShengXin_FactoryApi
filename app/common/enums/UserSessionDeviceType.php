<?php

namespace app\common\enums;

/**
 * 用户会话设备类型枚举
 */
enum UserSessionDeviceType: string
{
    case WEB = 'web';     // Web端
    case MOBILE = 'mobile'; // 移动端
    case APP = 'app';      // 应用端

    /**
     * 获取枚举描述
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::WEB => 'Web端',
            self::MOBILE => '移动端',
            self::APP => '应用端',
        };
    }

    /**
     * 获取所有枚举值
     */
    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * 根据值获取枚举实例
     */
    public static function fromValue(string $value): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }
        return null;
    }

    /**
     * 检测设备类型
     */
    public static function detectFromUserAgent(string $userAgent): self
    {
        $userAgent = strtolower($userAgent);

        if (
            strpos($userAgent, 'mobile') !== false ||
            strpos($userAgent, 'android') !== false ||
            strpos($userAgent, 'iphone') !== false ||
            strpos($userAgent, 'ipad') !== false
        ) {
            return self::MOBILE;
        }

        return self::WEB;
    }
}
