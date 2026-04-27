<?php

namespace app\common\enums;

/**
 * 接待类型
 * 自动生成于 2025-10-08 08:45:22
 */
enum VisitTypeEnum: string
{
    /**
     * 陌生接待
     */
    case STRANGER = 'stranger';
    /**
     * 客户接待
     */
    case CUSTOMER = 'customer';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::STRANGER => '陌生接待',
            self::CUSTOMER => '客户接待',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::STRANGER => 'stranger',
            self::CUSTOMER => 'customer',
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