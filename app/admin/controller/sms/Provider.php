<?php

namespace app\admin\controller\sms;

use app\admin\controller\AdminController;
use app\admin\entity\sms\SmsProvider as SmsProviderEntity;

/**
 * @property SmsProviderEntity $entity
 */
class Provider extends AdminController
{

    public function initialize()
    {
        parent::initialize();
        $this->entity = new SmsProviderEntity();
    }

    /**
     * 设置默认服务商
     */
    public function setDefault($id)
    {
        return $this->success($this->entity->setDefault($id));
    }
}
