<?php

declare(strict_types=1);

namespace app\admin\event\listener;

use app\admin\event\CronExecuteEvent;
use think\facade\Log;

/**
 * Cron 任务通知监听器
 * 
 * 用于在任务执行失败时发送通知（邮件、短信等）
 */
class CronNotificationListener
{
    /**
     * 处理 Cron 任务执行事件
     *
     * @param CronExecuteEvent $event Cron 任务执行事件
     * @return void
     */
    public function handle(CronExecuteEvent $event): void
    {
        // 只处理失败的任务
        if ($event->status !== \app\common\enums\CronEnums::LOG_STATUS_FAILED) {
            return;
        }

        try {
            // 这里可以实现各种通知逻辑
            $this->sendFailureNotification($event);

            Log::info('Cron 任务失败通知已发送', [
                'cron_id' => $event->cronId ?? 'unknown',
                'command' => $event->command
            ]);
        } catch (\Exception $e) {
            Log::error('发送 Cron 任务失败通知失败', [
                'error' => $e->getMessage(),
                'cron_id' => $event->cronId ?? 'unknown'
            ]);
        }
    }

    /**
     * 发送失败通知
     *
     * @param CronExecuteEvent $event
     * @return void
     */
    protected function sendFailureNotification(CronExecuteEvent $event): void
    {
        // TODO: 实现具体的通知逻辑
        // 例如：
        // - 发送邮件通知管理员
        // - 发送短信通知
        // - 发送钉钉/企业微信通知
        // - 记录到监控系统

        $notificationData = [
            'type' => 'cron_failure',
            'cron_id' => $event->cronId ?? 'unknown',
            'command' => $event->command,
            'error_message' => $event->errorMessage,
            'failed_at' => date('Y-m-d H:i:s', $event->endAt),
            'consuming' => $event->consuming,
        ];

        // 这里可以调用具体的通知服务
        // $this->emailService->send($notificationData);
        // $this->smsService->send($notificationData);

        Log::warning('Cron 任务执行失败，需要人工干预', $notificationData);
    }
}
