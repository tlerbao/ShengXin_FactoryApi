<?php

declare(strict_types=1);

namespace app\common\exceptions;

use app\common\enums\CodeEnum;

class ValidateFailedException extends BaseException
{
    protected $code = CodeEnum::VALIDATE_FAILED->value;
}
