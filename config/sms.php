<?php

// SMS 短信服务配置
return [
    // 默认超时时间（秒）
    'timeout' => 5.0,
    
    // 发送策略
    'default' => [
        'strategy' => \Overtrue\EasySms\Strategies\OrderStrategy::class,
        'gateways' => [],
    ],
    
    // 服务商网关配置（从数据库动态获取）
    'gateways' => [],
    
    // 全局选项
    'options' => [
        // 是否启用发送记录
        'enable_log' => true,
        
        // 是否启用统计
        'enable_statistics' => true,
        
        // 默认验证码模板编号
        'default_verify_template' => 'verify_code',
        
        // 默认通知模板编号
        'default_notify_template' => 'notify',
        
        // 手机号正则验证
        'mobile_regex' => '/^1[3-9]\d{9}$/',
        
        // 单次批量发送最大数量
        'batch_max_count' => 1000,
        
        // 是否启用失败重试
        'enable_retry' => true,
        
        // 重试次数
        'retry_times' => 3,
        
        // 重试间隔（秒）
        'retry_interval' => 1,
    ],
    
    // 服务商特殊配置
    'provider_configs' => [
        'aliyun' => [
            'name' => '阿里云短信',
            'fields' => [
                'access_key_id' => '访问密钥ID',
                'access_key_secret' => '访问密钥Secret',
                'sign_name' => '短信签名',
            ]
        ],
        'qcloud' => [
            'name' => '腾讯云短信',
            'fields' => [
                'sdk_app_id' => '短信应用ID',
                'secret_id' => '访问密钥ID', 
                'secret_key' => '访问密钥Secret',
                'sign_name' => '短信签名',
            ]
        ],
        'yunpian' => [
            'name' => '云片网',
            'fields' => [
                'api_key' => 'API Key',
            ]
        ],
    ],
    
    // 验证码配置
    'verify_code' => [
        // 验证码长度
        'length' => 6,
        
        // 验证码类型：numeric-数字，alpha-字母，mixed-混合
        'type' => 'numeric',
        
        // 有效期（分钟）
        'expire_minutes' => 5,
        
        // 同一手机号发送间隔（秒）
        'send_interval' => 60,
        
        // 每日单个手机号最大发送次数
        'daily_max_count' => 10,
    ],
];