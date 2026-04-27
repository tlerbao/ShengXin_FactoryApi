<?php

declare(strict_types=1);

namespace app\common\exceptions;

use app\common\enums\CodeEnum;

class PermissionForbiddenException extends BaseException
{
    protected $code = CodeEnum::PERMISSION_FORBIDDEN->value;

    protected $message = '权限不足, 请联系管理员';
}
