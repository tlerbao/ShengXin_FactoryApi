<?php

return [
    // 临时密钥有效期（秒）
    'temp_key_duration' => env('COS_TEMP_KEY_DURATION', 1800), // 默认30分钟

    // 允许上传的路径前缀
    'allowed_prefixes' => ['*'],

    // 最大文件大小（字节）
    'max_file_size' => env('COS_MAX_FILE_SIZE', 300 * 1024 * 1024), // 默认300MB

    // 允许的文件扩展名
    'allowed_extensions' => [
        // 图片
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'bmp',
        'svg',
        // 文档
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'txt',
        'rtf',
        // 压缩包
        'zip',
        'rar',
        '7z',
        'tar',
        'gz',
        // 视频
        'mp4',
        'avi',
        'mov',
        'wmv',
        'flv',
        'mkv',
        'webm',
        // 音频
        'mp3',
        'wav',
        'flac',
        'aac',
        'ogg',
        'wma',
        // 其他
        'json',
        'xml',
        'csv',
        'md'
    ],

    // 缓存配置
    'cache' => [
        'prefix' => 'cos_temp_credentials_',
        'expire_buffer' => 300, // 提前5分钟过期缓存
        'validity_buffer' => 600, // 提前10分钟判断凭证过期
    ],

    // 安全配置
    'security' => [
        'min_duration' => 900,  // 最小15分钟
        'max_duration' => 7200, // 最大2小时
        'enable_ip_whitelist' => false, // 是否启用IP白名单
        'ip_whitelist' => [], // IP白名单列表
    ],

    // 上传策略
    'upload_policy' => [
        'auto_path' => true, // 自动生成路径（年/月/日）
        'filename_hash' => true, // 文件名是否哈希化
        'overwrite' => false, // 是否允许覆盖同名文件
    ]
];
