<?php

namespace app\common\model;

use app\common\support\AndyModel;

class District extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            // 表名：ta_district -> district
            'name' => 'district',
            'field' => [
                'id',
                'name',
                'parent_id',
                'level',
                'is_leaf',
                'path_ids',
                'full_name',
                'initial',
                'initials',
                'pinyin',
                'extra',
                'suffix',
                'code',
                'area_code',
                'order',
            ],
            'isSoftDelete' => false,
            'isPaginate' => false,
            'sortField' => 'order',
            'sortDesc' => false,
        ];
    }
}
