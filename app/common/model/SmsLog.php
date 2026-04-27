<?php

namespace app\common\model;

use app\common\support\AndyModel;

class SmsLog extends AndyModel
{
    // 字段类型自动转换
    protected $type = [
        'variables' => 'json',
        'result' => 'json',
        'gateway_errors' => 'json',
        'sent_at' => 'datetime',  // 统一使用 datetime，简单粗暴！
    ];

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isSoftDelete' => false,
            'searchable' => [
                'mobile' => 'like',
                'provider_id' => '=',
                'template_id' => '=',
                'status' => '=',
                'business_type' => '=',
                'business_id' => '=',
            ],
        ];
    }

    // 关联服务商
    public function provider()
    {
        return $this->belongsTo(SmsProvider::class, 'provider_id');
    }

    // 关联模板
    public function template()
    {
        return $this->belongsTo(SmsTemplate::class, 'template_id');
    }

    // 关联创建人
    public function creator()
    {
        return $this->belongsTo(\app\common\model\User::class, 'creator_id');
    }

    // 发送状态常量
    const STATUS_SENDING = 0; // 发送中
    const STATUS_SUCCESS = 1; // 成功
    const STATUS_FAILED = 2;  // 失败

    // 获取状态名称
    public function getStatusName(): string
    {
        return match ($this->status) {
            self::STATUS_SENDING => '发送中',
            self::STATUS_SUCCESS => '成功',
            self::STATUS_FAILED => '失败',
            default => '未知',
        };
    }

    // 手机号脱敏
    public function getMaskedMobile(): string
    {
        if (strlen($this->mobile) === 11) {
            return substr($this->mobile, 0, 3) . '****' . substr($this->mobile, -4);
        }
        return $this->mobile;
    }
}
