<?php

namespace app\admin\controller\sms;

use app\admin\controller\AdminController;
use app\admin\entity\sms\SmsTemplate as SmsTemplateEntity;
use app\common\model\SmsTemplate;
use app\common\service\sms\SmsService;

/**
 * @property SmsTemplateEntity $entity
 */
class Template extends AdminController
{

    protected SmsService $smsService;

    public function initialize()
    {
        parent::initialize();
        $this->entity = new SmsTemplateEntity();
        $this->smsService = new SmsService();
    }

    public function index()
    {
        return $this->success($this->entity->setBeforeGetList(function ($query) {
            $query->with(['gateways' => function ($gatewayQuery) {
                $gatewayQuery->with('provider')->where('status', 1)->order('sort_order', 'asc');
            }]);
            return $query;
        })->getList());
    }

    public function test()
    {
        $mobile = '13624858884';
        $code = 'verify_code';
        $variables = ['code' => '123123'];

        return $this->smsService->send($mobile, $code, $variables);
    }


    /**
     * 获取模板的网关配置列表
     */
    public function gateway($id)
    {
        $template = $this->entity->find($id);
        if (!$template) {
            return $this->error('模板不存在');
        }

        $gateways = $template->getSupportedGateways();

        return $this->success($gateways);
    }
}
