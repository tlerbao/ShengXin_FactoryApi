<?php

namespace app\common\model;

use app\common\support\AndyModel;

class SmsProvider extends AndyModel
{
    // 字段类型自动转换
    protected $type = [
        'config' => 'json',
    ];

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isPaginate' => false,
            'searchable' => [
                'name' => 'like',
                'driver' => '=',
                'status' => '=',
            ],
            'sortField' => 'sort',
        ];
    }

    // 关联模板
    public function templates()
    {
        return $this->hasMany(SmsTemplate::class, 'provider_id');
    }


    // 关联发送记录
    public function logs()
    {
        return $this->hasMany(SmsLog::class, 'provider_id');
    }
}
