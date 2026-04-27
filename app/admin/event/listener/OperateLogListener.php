<?php

declare(strict_types=1);

namespace app\admin\event\listener;

use app\admin\event\OperateLogEvent;
use think\facade\Db;

/**
 * 操作日志监听器
 */
class OperateLogListener
{
    /**
     * 处理操作日志事件
     */
    public function handle(OperateLogEvent $event)
    {
        // 构建日志数据
        $logData = [
            'module'     => $event->module,
            'operate'    => $event->operate,
            'route'      => $event->route,
            'params'     => is_array($event->params) ? json_encode($event->params, JSON_UNESCAPED_UNICODE) : $event->params,
            'ip'         => $event->ip,
            'creator_id' => $event->creatorId,
            'method'     => $event->method,
            'description' => $event->description,
            'status'     => $event->success ? 1 : 0,
            'error_message' => $event->errorMessage,
            'http_code'  => $event->httpCode,
            'start_at'   => $event->startAt,
            'time_taken' => $event->timeTaken,
            'created_at' => time(),
        ];

        // 保存日志到数据库
        Db::name('log_operate')->insert($logData);
    }
}
