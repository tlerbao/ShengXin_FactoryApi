<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;

class DictType extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
        ];
    }
}
