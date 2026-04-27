<?php

namespace app\common\enums;

/**
 * 留资状态
 * 自动生成于 2025-10-08 08:45:26
 */
enum HasContactInfoEnum: string
{
    /**
     * 未留资
     */
    case NO = 'no';
    /**
     * 已留资
     */
    case YES = 'yes';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::NO => '未留资',
            self::YES => '已留资',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::NO => 'no',
            self::YES => 'yes',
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