<?php

return [
    // 默认执行周期（秒）
    'default_interval' => 60,

    // 最大执行时间（秒）
    'max_execution_time' => 3600,

    // 是否允许重叠执行
    'allow_overlapping' => false,

    // 是否单服务器模式
    'single_server' => true,

    // 日志保留天数
    'log_retention_days' => 30,

    // 执行周期配置
    'cycles' => [
        'everyMinute' => [
            'name' => '每分钟',
            'interval' => 60,
            'description' => '每分钟执行一次',
        ],
        'everyFiveMinutes' => [
            'name' => '每5分钟',
            'interval' => 300,
            'description' => '每5分钟执行一次',
        ],
        'everyTenMinutes' => [
            'name' => '每10分钟',
            'interval' => 600,
            'description' => '每10分钟执行一次',
        ],
        'everyFifteenMinutes' => [
            'name' => '每15分钟',
            'interval' => 900,
            'description' => '每15分钟执行一次',
        ],
        'everyThirtyMinutes' => [
            'name' => '每30分钟',
            'interval' => 1800,
            'description' => '每30分钟执行一次',
        ],
        'hourly' => [
            'name' => '每小时',
            'interval' => 3600,
            'description' => '每小时执行一次',
        ],
        'daily' => [
            'name' => '每天',
            'interval' => 86400,
            'description' => '每天执行一次',
        ],
        'weekly' => [
            'name' => '每周',
            'interval' => 604800,
            'description' => '每周执行一次',
        ],
        'monthly' => [
            'name' => '每月',
            'interval' => 2592000,
            'description' => '每月执行一次',
        ],
        'yearly' => [
            'name' => '每年',
            'interval' => 31536000,
            'description' => '每年执行一次',
        ],
        'custom' => [
            'name' => '自定义',
            'interval' => 0,
            'description' => '自定义执行时间',
        ],
    ],

    // 状态配置
    'status' => [
        1 => '启用',
        2 => '禁用',
    ],

    // 调度状态配置
    'schedule_status' => [
        1 => '启用',
        2 => '禁用',
    ],

    // 重叠执行配置
    'overlap_status' => [
        1 => '允许',
        2 => '禁止',
    ],

    // 单服务器配置
    'single_server_status' => [
        1 => '是',
        2 => '否',
    ],

    // 后台运行配置
    'background_status' => [
        1 => '是',
        2 => '否',
    ],

    // 执行状态配置
    'execution_status' => [
        1 => '成功',
        2 => '失败',
    ],

    // 命令前缀配置
    'command_prefixes' => [
        'app:' => '应用命令',
        'queue:' => '队列命令',
        'cache:' => '缓存命令',
        'config:' => '配置命令',
        'db:' => '数据库命令',
        'make:' => '生成命令',
        'route:' => '路由命令',
        'schedule:' => '调度命令',
    ],

    // 安全配置
    'security' => [
        // 允许执行的命令白名单
        'allowed_commands' => [
            'app:',
            'queue:',
            'cache:',
            'config:',
            'db:',
            'make:',
            'route:',
            'schedule:',
        ],
        // 禁止执行的命令黑名单
        'forbidden_commands' => [
            'rm -rf',
            'dd if=',
            'mkfs',
            'fdisk',
            'shutdown',
            'reboot',
            'halt',
            'poweroff',
        ],
        // 是否启用命令白名单验证
        'enable_whitelist' => true,
        // 是否启用命令黑名单验证
        'enable_blacklist' => true,
    ],

    // 监控配置
    'monitoring' => [
        // 是否启用执行时间监控
        'enable_execution_time_monitoring' => true,
        // 执行时间警告阈值（秒）
        'execution_time_warning_threshold' => 300,
        // 执行时间错误阈值（秒）
        'execution_time_error_threshold' => 1800,
        // 是否启用失败次数监控
        'enable_failure_count_monitoring' => true,
        // 失败次数警告阈值
        'failure_count_warning_threshold' => 5,
        // 失败次数错误阈值
        'failure_count_error_threshold' => 10,
    ],

    // 通知配置
    'notifications' => [
        // 是否启用邮件通知
        'enable_email_notification' => false,
        // 邮件通知收件人
        'email_recipients' => [],
        // 是否启用钉钉通知
        'enable_dingtalk_notification' => false,
        // 钉钉机器人Webhook
        'dingtalk_webhook' => '',
        // 是否启用企业微信通知
        'enable_wechat_notification' => false,
        // 企业微信机器人Webhook
        'wechat_webhook' => '',
    ],
];
