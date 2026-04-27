<?php

namespace app\common\enums;

/**
 * 设计风格
 * 自动生成于 2025-08-15 14:23:40
 */
enum StyleStyle: string
{
    /**
     * 日式
     */
    case CASE_A4C12D259FF2ADDCEC649A5ED8888769 = '6';
    /**
     * 简欧
     */
    case CASE_28C685026F279863610D6EA0656CB095 = '5';
    /**
     * 欧式
     */
    case CASE_E32AE82004B9B847B652784AE2EFD0FA = '4';
    /**
     * 北欧
     */
    case CASE_36099DE6DB9B296B79D6E2F5D3DC1084 = '3';
    /**
     * 新中式
     */
    case CASE_ED086CDD1E33B035F44166F75FA33445 = '2';
    /**
     * 现代简约
     */
    case CASE_26C35C6FC0C113B3CD84DAA561D50C92 = '1';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
            self::CASE_A4C12D259FF2ADDCEC649A5ED8888769 => '日式',
            self::CASE_28C685026F279863610D6EA0656CB095 => '简欧',
            self::CASE_E32AE82004B9B847B652784AE2EFD0FA => '欧式',
            self::CASE_36099DE6DB9B296B79D6E2F5D3DC1084 => '北欧',
            self::CASE_ED086CDD1E33B035F44166F75FA33445 => '新中式',
            self::CASE_26C35C6FC0C113B3CD84DAA561D50C92 => '现代简约',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
            self::CASE_A4C12D259FF2ADDCEC649A5ED8888769 => '6',
            self::CASE_28C685026F279863610D6EA0656CB095 => '5',
            self::CASE_E32AE82004B9B847B652784AE2EFD0FA => '4',
            self::CASE_36099DE6DB9B296B79D6E2F5D3DC1084 => '3',
            self::CASE_ED086CDD1E33B035F44166F75FA33445 => '2',
            self::CASE_26C35C6FC0C113B3CD84DAA561D50C92 => '1',
        };
    }

    /**
     * 断言枚举值是否有效
     * @param string $value
     * @return bool
     */
    public function assert(string $value): bool
    {
        return $this->value() === $value;
    }
}