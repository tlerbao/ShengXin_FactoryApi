<?php

namespace app\common\event\listener;

use app\common\event\LoginLogEvent;
use think\facade\Db;


class LoginLogListener
{
    /**
     * 处理登录日志事件
     *
     * @return void
     */
    public function handle(LoginLogEvent $event)
    {
        try {
            // 记录登录日志
            Db::name('log_login')->insert([
                'user_id' => $event->user_id,
                'username' => $event->username,
                'login_ip' => $event->login_ip,
                'browser' => $event->browser,
                'os' => $event->os,
                'login_time' => $event->login_time,
                'status' => $event->status,
                'failure_reason' => $event->failure_reason ?? '',
                'location' => $event->location ?? '',
                'device_type' => $event->device_type ?? '',
                'guard' => $event->guard ?? 'default',
                'created_at' => time()
            ]);
        } catch (\Exception $e) {
            // 记录日志错误，但不中断流程
            \think\facade\Log::error('登录日志记录失败：' . $e->getMessage());
        }
    }
}
