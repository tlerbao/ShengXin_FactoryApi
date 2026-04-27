<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\enums\StatusEnum;

class SmsTemplate extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'searchable' => [
                'name' => 'like',
                'code' => 'like',
                'provider_id' => '=',
                'type' => '=',
                'status' => '=',
            ],
            'sortField' => 'created_at',
            'sortDesc' => true,
        ];
    }

    // 字段类型自动转换
    protected $type = [
        'variables' => 'json',
    ];

    // 关联服务商
    public function provider()
    {
        return $this->belongsTo(SmsProvider::class, 'provider_id');
    }

    // 关联网关配置
    public function gateways()
    {
        return $this->hasMany(SmsTemplateGateway::class, 'template_id')->order('sort_order', 'asc');
    }

    // 关联发送记录
    public function logs()
    {
        return $this->hasMany(SmsLog::class, 'template_id');
    }



    /**
     * 获取指定服务商的网关配置
     * @param int $providerId 服务商ID
     * @return SmsTemplateGateway|null
     */
    public function getGatewayConfigByProvider(int $providerId): ?SmsTemplateGateway
    {
        return $this->gateways()
            ->where('provider_id', $providerId)
            ->where('status', StatusEnum::ENABLE->value())
            ->find();
    }

    /**
     * 检查是否支持指定服务商
     * @param int $providerId 服务商ID
     * @return bool
     */
    public function supportsProvider(int $providerId): bool
    {
        return $this->gateways()
            ->where('provider_id', $providerId)
            ->where('status', StatusEnum::ENABLE->value())
            ->count() > 0;
    }

    /**
     * 从模板内容中自动提取变量
     * @return array
     */
    public function extractVariables(): array
    {
        $content = $this->content ?? '';
        preg_match_all('/\{([^}]+)\}/', $content, $matches);
        return array_unique($matches[1] ?? []);
    }
}
