<?php

return [
    // 默认磁盘
    'default' => 'local',
    // 磁盘列表
    'disks'   => [
        'local'  => [
            'type' => 'local',
            'root'   => app()->getRuntimePath() . 'storage',
        ],
        'public' => [
            'type'     => 'local',
            'root'       => app()->getRootPath() . 'public/uploads',
            'url'        => env('FILESYSTEM_PUBLIC_URL', 'http://factory.test/uploads'),
            'visibility' => 'public',
        ],
        // 腾讯云COS配置
        'cos' => [
            // 驱动类型
            'type'       => 'cos',
            // 存储桶所在地域
            'region'     => env('COS_REGION', 'ap-beijing'),
            // 应用ID
            'app_id'     => env('COS_APPID', '1310839190'),
            // 密钥ID
            'secret_id'  => env('COS_SECRET_ID', ''),
            // 密钥KEY
            'secret_key' => env('COS_SECRET_KEY', ''),
            // 存储桶名称
            'bucket'     => env('COS_BUCKET', 'shengxin-cloud'),
            // CDN域名
            'cdn'        => env('COS_CDN', 'https://cloud.cdn.tlsxkj.com/'),
            // 可选，如果 bucket 为私有访问请打开此项
            'signed_url' => false,
        ],

        // 阿里云OSS配置
        'oss' => [
            // 驱动类型
            'type'       => 'oss',
            // 访问密钥ID
            'access_key' => env('OSS_ACCESS_KEY', ''),
            // 访问密钥密码
            'secret_key' => env('OSS_SECRET_KEY', ''),
            // OSS地域节点
            'end_point'  => env('OSS_END_POINT', 'oss-cn-beijing.aliyuncs.com'),
            // 存储空间名称
            'bucket'     => env('OSS_BUCKET', ''),
            // 是否使用自定义域名
            'is_cname'   => env('OSS_IS_CNAME', false),
            // 存储前缀
            'prefix'     => env('OSS_PREFIX', ''),
        ],

        // 七牛云存储配置
        'qiniu' => [
            // 驱动类型
            'type'       => 'qiniu',
            // 访问密钥
            'access_key' => env('QINIU_ACCESS_KEY', ''),
            // 密钥密码
            'secret_key' => env('QINIU_SECRET_KEY', ''),
            // 存储空间名称
            'bucket'     => env('QINIU_BUCKET', ''),
            // 访问域名
            'domain'     => env('QINIU_DOMAIN', ''),
        ],
    ],

];
