<?php

namespace app\common\model;

use app\common\support\AndyModel;

class FactoryOrderAttachment extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_order_attachment',
            'isSoftDelete' => false,
            'field' => [
                'id',
                'order_id',
                'stage_log_id',
                'status',
                'attachment_id',
                'path',
                'url',
                'type',
                'file_ext',
                'size',
                'name',
                'created_at',
                'updated_at',
            ],
            'isPaginate' => false,
            'sortField' => 'id',
            'sortDesc' => false,
        ];
    }
}
