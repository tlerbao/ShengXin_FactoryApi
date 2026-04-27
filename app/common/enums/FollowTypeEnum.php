<?php

namespace app\common\enums;

/**
 * 跟进类型
 * 自动生成于 2025-10-08 08:48:04
 */
enum FollowTypeEnum: string
{
    /**
     * 进店接待
     */
    case STORE = 'store';
    /**
     * 上门拜访
     */
    case HOME = 'home';
    /**
     * 电话拜访
     */
    case PHONE = 'phone';
    /**
     * 网络拜访
     */
    case ONLINE = 'online';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::STORE => '进店接待',
            self::HOME => '上门拜访',
            self::PHONE => '电话拜访',
            self::ONLINE => '网络拜访',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::STORE => 'store',
            self::HOME => 'home',
            self::PHONE => 'phone',
            self::ONLINE => 'online',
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