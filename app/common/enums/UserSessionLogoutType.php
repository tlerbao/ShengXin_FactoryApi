<?php

namespace app\common\enums;

/**
 * 用户会话下线类型枚举
 */
enum UserSessionLogoutType: int
{
    case NORMAL = 0;   // 主动退出
    case FORCED = 1;   // 强制下线
    case EXPIRED = 2;  // 过期下线

    /**
     * 获取枚举描述
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::NORMAL => '主动退出',
            self::FORCED => '强制下线',
            self::EXPIRED => '过期下线',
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
    public static function fromValue(int $value): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }
        return null;
    }
}
