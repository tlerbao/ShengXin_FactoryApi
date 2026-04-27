<?php

namespace app\common\enums;

/**
 * 设计费用
 * 自动生成于 2025-08-16 21:36:09
 */
enum CaseDesignCostEnum: string
{
    /**
     * 10-99元/平方
     */
    case CASE_10_99 = '1';
    /**
     * 100-299元/平方
     */
    case CASE_100_299 = '2';
    /**
     * 300-499元/平方
     */
    case CASE_300_499 = '3';
    /**
     * 500-999元/平方
     */
    case CASE_500_999 = '4';
    /**
     * 1000元/平方以上
     */
    case CASE_1000 = '5';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::CASE_10_99 => '10-99元/平方',
            self::CASE_100_299 => '100-299元/平方',
            self::CASE_300_499 => '300-499元/平方',
            self::CASE_500_999 => '500-999元/平方',
            self::CASE_1000 => '1000元/平方以上',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::CASE_10_99 => '1',
            self::CASE_100_299 => '2',
            self::CASE_300_499 => '3',
            self::CASE_500_999 => '4',
            self::CASE_1000 => '5',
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