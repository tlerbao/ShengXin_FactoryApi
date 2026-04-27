<?php

namespace app\common\enums;

/**
 * 短信服务商
 * 自动生成于 2025-08-15 11:52:37
 */
enum SmsDriver: string
{
    case ALI = 'aliyun';
    case TENCENT = 'qcloud';
    case YUNPIAN = 'yunpian';

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match ($this) {
            self::ALI => '阿里云',
            self::TENCENT => '腾讯云',
            self::YUNPIAN => '云片网',
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match ($this) {
            self::ALI => 'aliyun',
            self::TENCENT => 'qcloud',
            self::YUNPIAN => 'yunpian',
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
