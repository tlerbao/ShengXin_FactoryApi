<?php

namespace app\common\model;

use app\common\support\AndyModel;

class Attachment extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'attachment',
            'searchable' => [
                'filename' => 'like',
                'mime_type' => 'like',
                'file_ext' => '=',
                'driver' => '=',
                'file_size' => '=',
            ],
            'field' => [
                'id',
                'path',
                'url',
                'mime_type',
                'file_ext',
                'file_size',
                'filename',
                'driver',
                'created_at',
                'updated_at',
                'deleted_at',
            ]
        ];
    }
}
