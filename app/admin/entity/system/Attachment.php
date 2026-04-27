<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;

class Attachment extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
        ];
    }
}
