<?php

declare(strict_types=1);

namespace app\common\exceptions;

use app\common\enums\CodeEnum;


class LoginFailedException extends BaseException
{
    protected $code = CodeEnum::LOGIN_FAILED->value;

    protected $message = '登录失败，请检查您的邮箱和密码';
}
