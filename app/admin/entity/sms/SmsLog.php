<?php

namespace app\admin\entity\sms;

use app\common\support\AndyEntity;

class SmsLog extends AndyEntity
{
    /**
     * 重发失败短信
     */
    public function resendFailed(array $logIds): array
    {
        $results = [];
        
        foreach ($logIds as $logId) {
            $log = $this->find($logId);
            if (!$log || $log->status !== 2) { // 不是失败状态
                $results[] = [
                    'log_id' => $logId,
                    'success' => false,
                    'message' => '记录不存在或状态不正确'
                ];
                continue;
            }

            try {
                // 调用短信服务重发
                $smsService = new \app\common\service\sms\SmsService();
                $template = \app\common\model\SmsTemplate::find($log->template_id);
                
                if (!$template) {
                    throw new \Exception('模板不存在');
                }

                $success = $smsService->send($log->mobile, $template->code, $log->variables);
                
                $results[] = [
                    'log_id' => $logId,
                    'success' => $success,
                    'message' => $success ? '重发成功' : '重发失败'
                ];
                
            } catch (\Exception $e) {
                $results[] = [
                    'log_id' => $logId,
                    'success' => false,
                    'message' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
}