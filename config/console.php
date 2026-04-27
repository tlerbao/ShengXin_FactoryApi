<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        'app:test' => 'app\console\command\TestCommand',
        'schedule:run' => 'app\console\command\ScheduleRun',
        'schedule:list' => 'app\console\command\ScheduleList',
        'schedule:execute' => 'app\console\command\ScheduleExecute',
        'schedule:stats' => 'app\console\command\ScheduleStats',
        'sms:test' => 'app\console\command\SmsTest',
    ],
];
