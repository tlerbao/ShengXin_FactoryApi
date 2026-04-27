<?php

namespace app\admin\entity\factory;

use app\common\support\AndyEntity;

class Notice extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'modelClass' => \app\common\model\FactoryNotice::class,
        ];
    }
}
