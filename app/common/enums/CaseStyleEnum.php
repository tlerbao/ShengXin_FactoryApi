<?php

namespace app\common\enums;

/**
 * 设计风格
 * 自动生成于 2025-08-16 19:58:54
 */
enum CaseStyleEnum: string
{
/**
     * 日式
     */
    case ITEM_1 = '6';
/**
     * 简欧
     */
    case ITEM_2 = '5';
/**
     * 欧式
     */
    case ITEM_3 = '4';
/**
     * 北欧
     */
    case ITEM_4 = '3';
/**
     * 新中式
     */
    case ITEM_5 = '2';
/**
     * 现代简约
     */
    case ITEM_6 = '1';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match ($this) {
            self::ITEM_1 => '日式',
            self::ITEM_2 => '简欧',
            self::ITEM_3 => '欧式',
            self::ITEM_4 => '北欧',
            self::ITEM_5 => '新中式',
            self::ITEM_6 => '现代简约',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match ($this) {
            self::ITEM_1 => '6',
            self::ITEM_2 => '5',
            self::ITEM_3 => '4',
            self::ITEM_4 => '3',
            self::ITEM_5 => '2',
            self::ITEM_6 => '1',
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
