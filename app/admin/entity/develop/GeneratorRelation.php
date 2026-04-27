<?php

namespace app\admin\entity\develop;

use app\common\support\AndyEntity;

class GeneratorRelation extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isPaginate' => true
        ];
    }
}