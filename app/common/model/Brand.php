<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\support\model\DataRangScopeTrait;

class Brand extends AndyModel
{
    use DataRangScopeTrait;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'brand',
            'searchable' => [
                'brand_name' => 'like',
                'status' => '='
            ],
        ];
    }
}
