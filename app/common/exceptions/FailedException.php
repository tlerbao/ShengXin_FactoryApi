<?php

declare(strict_types=1);

namespace app\common\exceptions;

use app\common\enums\CodeEnum;

class FailedException extends BaseException
{
    protected $code = CodeEnum::FAILED->value;
}
