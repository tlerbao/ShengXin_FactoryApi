<?php

namespace app\admin\entity\sms;

use app\common\support\AndyEntity;
use app\common\enums\StatusEnum;

/**
 * @mixin \app\common\model\SmsTemplate
 */
class SmsTemplate extends AndyEntity
{
    /**
     * 获取模板支持的网关配置列表（按优先级排序）
     * @return array
     */
    public function getSupportedGateways()
    {
        return $this->gateways()
            ->where('status', StatusEnum::ENABLE->value())
            ->with('provider')
            ->order('sort_order', 'asc')
            ->select();
    }
}
