<?php

namespace app\admin\controller\sms;

use app\admin\controller\AdminController;
use app\common\service\sms\SmsService;

class Send extends AdminController
{
    protected SmsService $smsService;

    public function initialize()
    {
        parent::initialize();
        $this->smsService = new SmsService();
    }

    /**
     * 发送短信
     */
    public function send()
    {
        $mobile = $this->request->param('mobile');
        $templateCode = $this->request->param('template_code');
        $variables = $this->request->param('variables', []);
        $options = $this->request->param('options', []);

        if (!$mobile || !$templateCode) {
            return $this->error('手机号和模板编号不能为空');
        }

        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
            return $this->error('手机号格式不正确');
        }

        try {
            // 添加创建者信息
            $options['creator_id'] = $this->getUserId() ?? 0;
            $options['business_type'] = $options['business_type'] ?? 'manual_send';
            
            $result = $this->smsService->send($mobile, $templateCode, $variables, $options);

            if ($result) {
                return $this->success('短信发送成功');
            } else {
                return $this->error('短信发送失败');
            }
        } catch (\Exception $e) {
            return $this->error('短信发送失败：' . $e->getMessage());
        }
    }

    /**
     * 批量发送短信
     */
    public function batchSend()
    {
        $mobiles = $this->request->param('mobiles', []);
        $templateCode = $this->request->param('template_code');
        $variables = $this->request->param('variables', []);
        $options = $this->request->param('options', []);

        if (empty($mobiles) || !$templateCode) {
            return $this->error('手机号列表和模板编号不能为空');
        }

        // 限制批量发送数量
        $maxBatchSize = 100;
        if (count($mobiles) > $maxBatchSize) {
            return $this->error("批量发送数量不能超过{$maxBatchSize}个");
        }

        // 验证手机号格式
        $invalidMobiles = [];
        foreach ($mobiles as $mobile) {
            if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
                $invalidMobiles[] = $mobile;
            }
        }

        if (!empty($invalidMobiles)) {
            return $this->error('以下手机号格式不正确：' . implode(', ', $invalidMobiles));
        }

        try {
            // 添加创建者信息
            $options['creator_id'] = $this->getUserId() ?? 0;
            $options['business_type'] = $options['business_type'] ?? 'batch_send';

            $results = $this->smsService->batchSend($mobiles, $templateCode, $variables, $options);

            return $this->success($results);
        } catch (\Exception $e) {
            return $this->error('批量发送失败：' . $e->getMessage());
        }
    }

    /**
     * 发送验证码
     */
    public function sendVerifyCode()
    {
        $mobile = $this->request->param('mobile');
        $code = $this->request->param('code');
        $options = $this->request->param('options', []);

        if (!$mobile || !$code) {
            return $this->error('手机号和验证码不能为空');
        }

        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
            return $this->error('手机号格式不正确');
        }

        try {
            // 添加创建者信息
            $options['creator_id'] = $this->getUserId() ?? 0;
            $options['business_type'] = $options['business_type'] ?? 'verify_code';

            $result = $this->smsService->sendVerifyCode($mobile, $code, $options);

            if ($result) {
                return $this->success('验证码发送成功');
            } else {
                return $this->error('验证码发送失败');
            }
        } catch (\Exception $e) {
            return $this->error('验证码发送失败：' . $e->getMessage());
        }
    }

    /**
     * 获取当前用户ID
     */
    protected function getUserId(): ?int
    {
        // 从JWT token或session中获取用户ID
        // 这里需要根据你的认证机制调整
        return $this->request->user['id'] ?? null;
    }
}