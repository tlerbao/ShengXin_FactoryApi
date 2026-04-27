<?php

namespace app\common\enums;

enum CodeEnum: int
{
    case SUCCESS = 10000; // 成功
    case LOST_LOGIN = 10001; //  登录失效
    case VALIDATE_FAILED = 10002; // 验证错误
    case PERMISSION_FORBIDDEN = 10003; // 权限禁止
    case LOGIN_FAILED = 10004; // 登录失败
    case FAILED = 10005; // 操作失败
    case LOGIN_EXPIRED = 10006; // 登录失效
    case LOGIN_BLACKLIST = 10007; // 黑名单
    case LOGIN_GRACE_PERIOD = 10009; // 登录凭证宽限期
    case USER_FORBIDDEN = 10008; // 账户被禁
    case WECHAT_RESPONSE_ERROR = 40000;

    public function name(): string
    {
        return match ($this) {
            self::SUCCESS => '成功',
            self::LOST_LOGIN => '登录失效',
            self::VALIDATE_FAILED => '验证错误',
            self::PERMISSION_FORBIDDEN => '权限禁止',
            self::LOGIN_FAILED => '登录失败',
            self::FAILED => '操作失败',
            self::LOGIN_EXPIRED => '登录失效',
            self::LOGIN_BLACKLIST => '黑名单',
            self::LOGIN_GRACE_PERIOD => '登录凭证宽限期',
            self::USER_FORBIDDEN => '账户被禁',
            self::WECHAT_RESPONSE_ERROR => '微信响应错误',
        };
    }

    public function value(): int
    {
        return match ($this) {
            self::SUCCESS => 10000,
            self::LOST_LOGIN => 10001,
            self::VALIDATE_FAILED => 10002,
            self::PERMISSION_FORBIDDEN => 10003,
            self::LOGIN_FAILED => 10004,
            self::FAILED => 10005,
            self::LOGIN_EXPIRED => 10006,
            self::LOGIN_BLACKLIST => 10007,
            self::LOGIN_GRACE_PERIOD => 10009,
            self::USER_FORBIDDEN => 10008,
            self::WECHAT_RESPONSE_ERROR => 40000,
        };
    }

    public function assert(int $value): bool
    {
        return $this->value === $value;
    }
}
