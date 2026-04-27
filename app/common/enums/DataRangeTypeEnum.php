<?php

namespace app\common\enums;

/**
 * 数据权限
 * 自动生成于 2025-09-11 19:40:22
 */
enum DataRangeTypeEnum: string
{
/**
     * 全部
     */
    case ALL = 'all';
/**
     * 自定义
     */
    case CUSTOM = 'custom';
/**
     * 仅本人数据
     */
    case SELF = 'self';
/**
     * 部门数据
     */
    case DEPARTMENT = 'department';
/**
     * 部门及子部门数据
     */
    case DEPARTMENT_DOWN = 'department_down';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match ($this) {
            self::ALL => '全部',
            self::CUSTOM => '自定义',
            self::SELF => '仅本人数据',
            self::DEPARTMENT => '部门数据',
            self::DEPARTMENT_DOWN => '部门及子部门数据',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match ($this) {
            self::ALL => 'all',
            self::CUSTOM => 'custom',
            self::SELF => 'self',
            self::DEPARTMENT => 'department',
            self::DEPARTMENT_DOWN => 'department_down',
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
