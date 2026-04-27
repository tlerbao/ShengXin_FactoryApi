<?php

namespace app\admin\entity\sms;

use app\common\support\AndyEntity;

class SmsProvider extends AndyEntity
{
    /**
     * 设置默认服务商
     */
    public function setDefault(int $id): bool
    {
        // 取消其他默认服务商
        $this->where('is_default', 1)->update(['is_default' => 0]);

        // 设置当前为默认
        return $this->where('id', $id)->update(['is_default' => 1]) > 0;
    }
}
