<?php

namespace app\common\model;

use app\common\support\AndyModel;

class FactoryNotice extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_notice',
            'field' => [
                'id',
                'title',
                'content',
                'thumbnail',
                'is_top',
                'sort',
                'status',
                'creator_id',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
            'searchable' => [
                'title' => 'like',
                'status' => '=',
                'is_top' => '=',
            ],
            'sortField' => 'is_top',
            'sortDesc' => true,
            'defaultOrder' => [
                'is_top' => 'desc',
                'sort' => 'desc',
                'id' => 'desc',
            ],
        ];
    }
}
