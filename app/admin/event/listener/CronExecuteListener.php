<?php

declare(strict_types=1);

namespace app\admin\event\listener;

use app\admin\event\CronExecuteEvent;
use app\common\model\CronLog;
use think\facade\Db;
use think\facade\Log;

/**
 * Cron 任务执行事件监听器
 */
class CronExecuteListener
{
    /**
     * 处理 Cron 任务执行事件
     *
     * @param CronExecuteEvent $event Cron 任务执行事件
     * @return void
     */
    public function handle(CronExecuteEvent $event): void
    {
        try {
            // 检查必要字段
            if ($event->cronId === null || empty($event->command)) {
                Log::error('Cron 任务执行信息不完整，无法保存日志', [
                    'cron_id' => $event->cronId,
                    'command' => $event->command
                ]);
                return;
            }

            // 获取执行数据
            $logData = $event->getData();

            // 确保数据库连接使用正确的字符集
            Db::execute("SET NAMES utf8mb4");

            // 保存执行日志到数据库
            $cronLog = CronLog::create($logData);

            Log::info('Cron 任务执行日志已保存', [
                'id' => $cronLog->id,
                'cron_id' => $event->cronId,
                'command' => $event->command,
                'status' => $event->status
            ]);
        } catch (\Exception $e) {
            Log::error('保存 Cron 任务执行日志失败', [
                'error' => $e->getMessage(),
                'data' => $event->getData()
            ]);
        }
    }
}
