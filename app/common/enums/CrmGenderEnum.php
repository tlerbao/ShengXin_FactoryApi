<?php

namespace app\common\enums;

/**
 * 性别
 * 自动生成于 2025-08-17 09:44:39
 */
enum CrmGenderEnum: string
{
    /**
     * 男
     */
    case MALE = '男';
    /**
     * 女
     */
    case FEMALE = '女';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::MALE => '男',
            self::FEMALE => '女',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::MALE => '男',
            self::FEMALE => '女',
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