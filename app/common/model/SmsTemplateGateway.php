<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\enums\StatusEnum;
use app\admin\entity\sms\SmsTemplate as SmsTemplateEntity;
use app\common\service\sms\SmsService;

class SmsTemplateGateway extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isSoftDelete' => false,
            'searchable' => [
                'template_id' => '=',
                'provider_id' => '=',
                'gateway_template_id' => 'like',
                'status' => '=',
            ],
            'sortField' => 'sort_order',
            'sortDesc' => false,
        ];
    }

    // 字段类型自动转换
    protected $type = [
        'variables' => 'json',
        'config' => 'json',
    ];

    // variables字段修改器：自动从template_content中提取变量
    protected function setVariablesAttr($value, $data)
    {
        // 如果有自定义模板内容，从中提取变量
        if (isset($data['template_content']) && !empty($data['template_content'])) {
            preg_match_all('/\{(\w+)\}/', $data['template_content'], $matches);
            return !empty($matches[1]) ? array_unique($matches[1]) : [];
        }

        // 如果没有自定义内容，返回原值或空数组
        return $value ?: [];
    }

    // 关联模板
    public function template()
    {
        return $this->belongsTo(SmsTemplate::class, 'template_id');
    }

    // 关联服务商
    public function provider()
    {
        return $this->belongsTo(SmsProvider::class, 'provider_id');
    }

    /**
     * 检查是否为模板型网关（需要template_id）
     * @return bool
     */
    public function isTemplateType(): bool
    {
        return $this->send_type === 'template';
    }

    /**
     * 检查是否为内容型网关（需要content）
     * @return bool
     */
    public function isContentType(): bool
    {
        return $this->send_type === 'content';
    }

    /**
     * 获取发送时使用的内容
     * @param array $variables 变量替换数组
     * @return string
     */
    public function getProcessedContent(array $variables = []): string
    {
        $content = $this->template_content ?: $this->template->content;
        return app(SmsService::class)->renderTemplate($content, $variables);
    }

    /**
     * 获取完整的网关配置（包含模板ID、签名等）
     * @return array
     */
    public function getGatewayConfig(): array
    {
        $config = $this->config ?? [];

        // 根据发送类型设置不同的基础配置
        $baseConfig = [];

        if ($this->send_type === 'template') {
            // 模板型网关需要 template 和 sign_name
            $baseConfig['template'] = $this->gateway_template_id;
            $baseConfig['sign_name'] = $this->sign_name;
        } elseif ($this->send_type === 'content') {
            // 内容型网关只需要 sign_name，不需要 template 和额外的 data
            if (!empty($this->sign_name)) {
                $baseConfig['sign_name'] = $this->sign_name;
            }
        }

        return array_merge($baseConfig, $config);
    }
}
