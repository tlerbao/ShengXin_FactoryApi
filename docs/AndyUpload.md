# AndyUpload 文件上传类使用文档

## 概述

`AndyUpload` 是一个功能强大且易用的文件上传工具类，基于 ThinkPHP 框架开发，提供了简单统一的接口来处理文件上传、保存和管理。该类支持多种存储驱动，包括本地存储、阿里云 OSS、腾讯云 COS 和七牛云存储。

## 特性

- 支持多种存储驱动（本地存储、阿里云 OSS、腾讯云 COS、七牛云）
- 提供单文件和多文件上传
- 内置文件验证功能
- 支持自定义存储路径
- 支持远程文件获取与保存
- 支持直接保存内容到文件
- 支持文件删除操作
- 支持链式调用方法

## 安装

`AndyUpload` 类是框架的内置组件，无需额外安装。只需确保相关驱动配置正确即可使用。

## 基本使用

### 初始化上传类

```php
// 方法一：构造函数初始化（指定驱动和路径）
$upload = new \app\common\support\AndyUpload('local', 'uploads/images');

// 方法二：静态方法初始化（指定驱动和路径）
$upload = \app\common\support\AndyUpload::instance('local', 'uploads/images');

// 方法三：使用默认驱动初始化（路径默认为当前日期，如：20250505）
$upload = new \app\common\support\AndyUpload();
```

### 设置存储驱动

```php
// 设置为本地存储
$upload->setDriver(\app\common\support\AndyUpload::LOCAL);

// 设置为阿里云 OSS
$upload->setDriver(\app\common\support\AndyUpload::OSS);

// 设置为腾讯云 COS
$upload->setDriver(\app\common\support\AndyUpload::QCLOUD);

// 设置为七牛云存储
$upload->setDriver(\app\common\support\AndyUpload::QINIU);
```

### 设置存储路径

```php
// 设置存储路径
$upload->setPath('uploads/images');
```

### 设置验证规则

```php
// 自定义验证规则
$upload->setValidate([
    'fileSize' => 5 * 1024 * 1024,  // 限制文件大小为 5MB
    'fileExt'  => 'jpg,jpeg,png',   // 限制文件后缀
    'fileMime' => 'image/jpeg,image/png', // 限制文件 MIME 类型
]);

// 使用预设的图片验证规则
$upload->validateImage();

// 使用预设的文件验证规则
$upload->validateFile();
```

## 上传文件

### 上传单个文件

```php
try {
    // 获取上传文件对象
    $file = request()->file('file');

    // 上传文件
    $result = $upload->upload($file);

    // 输出上传结果
    return json($result);
} catch (\Exception $e) {
    return json(['code' => 0, 'msg' => $e->getMessage()]);
}
```

上传成功后返回的结果示例：

```php
[
    'url'      => 'http://example.com/uploads/20250505/file.jpg', // 文件访问URL
    'path'     => 'uploads/20250505/file.jpg',                   // 文件存储路径
    'filename' => 'original.jpg',                                // 原始文件名
    'size'     => 1024,                                          // 文件大小（字节）
    'mime'     => 'image/jpeg',                                  // 文件MIME类型
    'ext'      => 'jpg',                                         // 文件扩展名
    'driver'   => 'local'                                        // 使用的存储驱动
]
```

### 上传多个文件

```php
try {
    // 获取上传文件数组
    $files = request()->file();

    // 上传多个文件
    $results = $upload->uploadMultiple($files);

    // 输出上传结果
    return json($results);
} catch (\Exception $e) {
    return json(['code' => 0, 'msg' => $e->getMessage()]);
}
```

## 保存内容和远程文件

### 保存字符串内容到文件

```php
try {
    // 要保存的内容
    $content = 'Hello, World!';

    // 保存文件名
    $saveName = 'hello.txt';

    // 保存内容到文件
    $result = $upload->saveContent($content, $saveName);

    // 输出保存结果
    return json($result);
} catch (\Exception $e) {
    return json(['code' => 0, 'msg' => $e->getMessage()]);
}
```

### 保存远程文件

```php
try {
    // 远程文件URL
    $url = 'https://example.com/image.jpg';

    // 保存远程文件（自动生成文件名）
    $result = $upload->saveRemote($url);

    // 保存远程文件（指定文件名和路径）
    // $result = $upload->saveRemote($url, 'custom.jpg', 'remote/images');

    // 输出保存结果
    return json($result);
} catch (\Exception $e) {
    return json(['code' => 0, 'msg' => $e->getMessage()]);
}
```

## 删除文件

```php
// 删除文件
$result = $upload->delete('uploads/20250505/file.jpg');

// $result 为布尔值，表示删除是否成功
```

## 完整示例

以下是一个完整的控制器示例，展示了如何处理文件上传：

```php
<?php

namespace app\admin\controller;

use app\common\support\AndyUpload;
use think\Response;

class UploadController
{
    /**
     * 上传单个图片
     */
    public function uploadImage(): Response
    {
        try {
            // 获取上传文件
            $file = request()->file('image');

            if (!$file) {
                return json(['code' => 0, 'msg' => '请选择要上传的图片']);
            }

            // 创建上传实例，使用本地存储，保存到 uploads/images 目录
            $upload = AndyUpload::instance(AndyUpload::LOCAL, 'uploads/images');

            // 设置图片验证规则
            $upload->validateImage();

            // 上传图片
            $result = $upload->upload($file);

            // 返回上传结果
            return json(['code' => 1, 'msg' => '上传成功', 'data' => $result]);
        } catch (\Exception $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * 上传多个文件
     */
    public function uploadFiles(): Response
    {
        try {
            // 获取上传文件
            $files = request()->file();

            if (empty($files)) {
                return json(['code' => 0, 'msg' => '请选择要上传的文件']);
            }

            // 创建上传实例，使用默认驱动
            $upload = new AndyUpload();

            // 设置文件验证规则
            $upload->validateFile();

            // 上传文件
            $results = $upload->uploadMultiple($files);

            // 返回上传结果
            return json(['code' => 1, 'msg' => '上传成功', 'data' => $results]);
        } catch (\Exception $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * 保存远程图片
     */
    public function saveRemoteImage(): Response
    {
        try {
            // 获取远程图片URL
            $url = request()->param('url');

            if (empty($url)) {
                return json(['code' => 0, 'msg' => '请提供远程图片URL']);
            }

            // 创建上传实例，使用OSS驱动
            $upload = new AndyUpload(AndyUpload::OSS);

            // 保存远程图片
            $result = $upload->saveRemote($url);

            // 返回保存结果
            return json(['code' => 1, 'msg' => '保存成功', 'data' => $result]);
        } catch (\Exception $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
    }
}
```

## 注意事项

1. 使用不同的存储驱动前，需要确保相应的配置已经正确设置。配置文件通常位于 `config/filesystem.php`。

2. 上传前务必设置合适的验证规则，以确保文件安全和符合要求。

3. 上传成功后会触发 `AttachmentEvent` 事件，可以通过监听此事件来实现自定义的附件处理逻辑。

4. 对于大文件上传，可能需要调整 PHP 的相关配置，如 `upload_max_filesize` 和 `post_max_size`。

## 配置示例

以下是 `config/filesystem.php` 的配置示例：

```php
return [
    // 默认磁盘
    'default' => env('filesystem.driver', 'local'),
    // 磁盘列表
    'disks'   => [
        'local'  => [
            'type' => 'local',
            'root' => app()->getRuntimePath() . 'storage',
            'url'  => '/storage',
        ],
        'public' => [
            'type'       => 'local',
            'root'       => app()->getRootPath() . 'public/storage',
            'url'        => '/storage',
            'visibility' => 'public',
        ],
        'oss'    => [
            'type'         => 'aliyun',
            'prefix'       => '',
            'accessId'     => env('aliyun.accessId'),
            'accessSecret' => env('aliyun.accessSecret'),
            'bucket'       => env('aliyun.bucket'),
            'endpoint'     => env('aliyun.endpoint'),
            'url'          => env('aliyun.url'),
        ],
        'cos'    => [
            'type'         => 'qcloud',
            'prefix'       => '',
            'region'       => env('qcloud.region'),
            'credentials'  => [
                'appId'      => env('qcloud.appId'),
                'secretId'   => env('qcloud.secretId'),
                'secretKey'  => env('qcloud.secretKey'),
            ],
            'bucket'       => env('qcloud.bucket'),
            'timeout'      => 60,
            'connect_timeout' => 60,
            'cdn'          => env('qcloud.cdn'),
            'scheme'       => 'https',
            'domain'       => env('qcloud.domain'),
        ],
        'qiniu'  => [
            'type'         => 'qiniu',
            'prefix'       => '',
            'accessKey'    => env('qiniu.accessKey'),
            'secretKey'    => env('qiniu.secretKey'),
            'bucket'       => env('qiniu.bucket'),
            'url'          => env('qiniu.url'),
        ],
    ],
];
```

## 上传验证配置示例

以下是 `config/upload.php` 的配置示例：

```php
return [
    // 图片上传验证规则
    'image' => [
        'fileSize' => 10 * 1024 * 1024,  // 最大10MB
        'fileExt'  => 'jpg,jpeg,png,gif,bmp,webp',
        'fileMime' => 'image/jpeg,image/png,image/gif,image/bmp,image/webp',
    ],

    // 文件上传验证规则
    'file'  => [
        'fileSize' => 100 * 1024 * 1024,  // 最大100MB
        'fileExt'  => 'jpg,jpeg,png,gif,bmp,webp,mp4,zip,rar,doc,docx,xls,xlsx,ppt,pptx,pdf,txt',
    ],
];
```
