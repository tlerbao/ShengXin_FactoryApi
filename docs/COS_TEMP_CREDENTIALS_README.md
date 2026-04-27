# 腾讯云 COS 临时密钥功能使用说明

## 概述

本功能为前端直传文件到腾讯云 COS 提供临时密钥服务，具有以下特点：

- **安全性高**：使用临时密钥，避免永久密钥泄露风险
- **性能优化**：内置缓存机制，减少重复请求
- **配置灵活**：支持多种配置选项和权限控制
- **错误处理**：完善的异常处理和日志记录
- **易于使用**：简洁的 API 接口设计

## 安装依赖

### 1. 安装腾讯云 STS SDK

```bash
composer require qcloud_sts/qcloud-sts-sdk
```

**注意**：如果遇到 PHP 版本兼容问题，请确保 PHP 版本 >= 8.0

### 2. 验证安装

检查 `vendor/qcloud_sts` 目录是否存在，确认 SDK 安装成功。

## 配置说明

### 1. COS 基础配置

在 `config/filesystem.php` 中配置 COS 信息：

```php
'cos' => [
    'type'       => 'cos',
    'region'     => env('COS_REGION', 'ap-beijing'),
    'app_id'     => env('COS_APPID', '1310839190'),
    'secret_id'  => env('COS_SECRET_ID', ''),
    'secret_key' => env('COS_SECRET_KEY', ''),
    'bucket'     => env('COS_BUCKET', 'your-bucket'),
    'cdn'        => env('COS_CDN', 'https://your-cdn-domain.com/'),
    'signed_url' => false,
],
```

### 2. COS 扩展配置

在 `config/cos.php` 中配置详细参数：

```php
return [
    // 临时密钥有效期（秒）
    'temp_key_duration' => env('COS_TEMP_KEY_DURATION', 1800), // 30分钟

    // 允许上传的路径前缀
    'allowed_prefixes' => [
        'uploads/*',
        'images/*',
        'files/*',
        'temp/*',
        'documents/*',
        'media/*'
    ],

    // 最大文件大小（字节）
    'max_file_size' => env('COS_MAX_FILE_SIZE', 100 * 1024 * 1024), // 100MB

    // 允许的文件扩展名
    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'zip', 'rar', '7z', 'mp4', 'avi', 'mov', 'mp3'
    ],

    // 安全配置
    'security' => [
        'min_duration' => 900,  // 最小15分钟
        'max_duration' => 7200, // 最大2小时
    ],
];
```

### 3. 环境变量配置

在 `.env` 文件中添加：

```env
# 腾讯云 COS 配置
COS_REGION=ap-beijing
COS_APPID=1310839190
COS_SECRET_ID=
COS_SECRET_KEY=
COS_BUCKET=your-bucket
COS_CDN=https://your-cdn-domain.com/

# COS 临时密钥配置
COS_TEMP_KEY_DURATION=1800
COS_MAX_FILE_SIZE=104857600
```

## API 接口

### 1. 获取临时密钥

**接口地址**：`POST /admin/system/upload/cosCredentials`

**请求参数**：

| 参数名   | 类型   | 必填 | 说明                            |
| -------- | ------ | ---- | ------------------------------- |
| duration | int    | 否   | 临时密钥有效期（秒），默认 1800 |
| path     | string | 否   | 上传路径前缀                    |
| prefixes | array  | 否   | 允许的资源前缀列表              |

**请求示例**：

```javascript
// 基础请求
fetch("/admin/system/upload/cosCredentials", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
  },
});

// 带参数请求
fetch("/admin/system/upload/cosCredentials", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
  },
  body: JSON.stringify({
    duration: 3600, // 1小时
    path: "images/avatar/",
    prefixes: ["images/avatar/*"],
  }),
});
```

**响应示例**：

```json
{
  "code": 10000,
  "message": "获取临时凭证成功",
  "data": {
    "credentials": {
      "tmpSecretId": "tmp-secret-id-placeholder",
      "tmpSecretKey": "tmp-secret-key-placeholder",
      "sessionToken": "session-token-placeholder"
    },
    "bucket": "your-bucket-1310839190",
    "region": "ap-beijing",
    "cdn": "https://your-cdn-domain.com/",
    "startTime": 1589256883,
    "expiredTime": 1589258683,
    "policy": {
      "bucket": "your-bucket-1310839190",
      "region": "ap-beijing",
      "uploadPath": "2024/01/15/",
      "maxFileSize": 104857600,
      "allowedExtensions": ["jpg", "png", "pdf"],
      "filenameHash": true,
      "overwrite": false,
      "expireTime": 1589258683
    }
  }
}
```

### 2. 验证上传文件

**接口地址**：`POST /admin/system/upload/validateUpload`

**请求参数**：

| 参数名   | 类型   | 必填 | 说明             |
| -------- | ------ | ---- | ---------------- |
| filename | string | 是   | 文件名           |
| filesize | int    | 是   | 文件大小（字节） |

**请求示例**：

```javascript
fetch("/admin/system/upload/validateUpload", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
  },
  body: JSON.stringify({
    filename: "avatar.jpg",
    filesize: 1024000,
  }),
});
```

## 前端使用示例

### 1. Vue.js 示例

```vue
<template>
  <div>
    <input type="file" @change="handleFileSelect" />
    <button @click="uploadFile" :disabled="!selectedFile">上传文件</button>
    <div v-if="uploadProgress">上传进度: {{ uploadProgress }}%</div>
  </div>
</template>

<script>
import COS from "cos-js-sdk-v5";

export default {
  data() {
    return {
      selectedFile: null,
      uploadProgress: 0,
      cosClient: null,
    };
  },

  methods: {
    handleFileSelect(event) {
      this.selectedFile = event.target.files[0];
    },

    async uploadFile() {
      if (!this.selectedFile) return;

      try {
        // 1. 获取临时密钥
        const credentials = await this.getTempCredentials();

        // 2. 初始化 COS 客户端
        this.initCosClient(credentials);

        // 3. 上传文件
        await this.performUpload(credentials);
      } catch (error) {
        console.error("上传失败:", error);
      }
    },

    async getTempCredentials() {
      const response = await fetch("/admin/system/upload/cosCredentials", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          path: "uploads/images/",
        }),
      });

      const result = await response.json();
      if (result.code !== 10000) {
        throw new Error(result.message);
      }

      return result.data;
    },

    initCosClient(credentials) {
      this.cosClient = new COS({
        getAuthorization: (options, callback) => {
          callback({
            TmpSecretId: credentials.credentials.tmpSecretId,
            TmpSecretKey: credentials.credentials.tmpSecretKey,
            SecurityToken: credentials.credentials.sessionToken,
            StartTime: credentials.startTime,
            ExpiredTime: credentials.expiredTime,
          });
        },
      });
    },

    async performUpload(credentials) {
      const fileName = `${credentials.policy.uploadPath}${Date.now()}_${
        this.selectedFile.name
      }`;

      return new Promise((resolve, reject) => {
        this.cosClient.putObject(
          {
            Bucket: credentials.bucket,
            Region: credentials.region,
            Key: fileName,
            Body: this.selectedFile,
            onProgress: (progressData) => {
              this.uploadProgress = Math.round(progressData.percent * 100);
            },
          },
          (err, data) => {
            if (err) {
              reject(err);
            } else {
              console.log("上传成功:", data.Location);
              resolve(data);
            }
          }
        );
      });
    },
  },
};
</script>
```

### 2. React 示例

```jsx
import React, { useState } from "react";
import COS from "cos-js-sdk-v5";

function FileUpload() {
  const [selectedFile, setSelectedFile] = useState(null);
  const [uploadProgress, setUploadProgress] = useState(0);
  const [uploading, setUploading] = useState(false);

  const handleFileSelect = (event) => {
    setSelectedFile(event.target.files[0]);
  };

  const getTempCredentials = async () => {
    const response = await fetch("/admin/system/upload/cosCredentials", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
    });

    const result = await response.json();
    if (result.code !== 10000) {
      throw new Error(result.message);
    }

    return result.data;
  };

  const uploadFile = async () => {
    if (!selectedFile) return;

    setUploading(true);
    setUploadProgress(0);

    try {
      // 获取临时密钥
      const credentials = await getTempCredentials();

      // 初始化 COS 客户端
      const cos = new COS({
        getAuthorization: (options, callback) => {
          callback({
            TmpSecretId: credentials.credentials.tmpSecretId,
            TmpSecretKey: credentials.credentials.tmpSecretKey,
            SecurityToken: credentials.credentials.sessionToken,
            StartTime: credentials.startTime,
            ExpiredTime: credentials.expiredTime,
          });
        },
      });

      // 上传文件
      const fileName = `${credentials.policy.uploadPath}${Date.now()}_${
        selectedFile.name
      }`;

      cos.putObject(
        {
          Bucket: credentials.bucket,
          Region: credentials.region,
          Key: fileName,
          Body: selectedFile,
          onProgress: (progressData) => {
            setUploadProgress(Math.round(progressData.percent * 100));
          },
        },
        (err, data) => {
          setUploading(false);
          if (err) {
            console.error("上传失败:", err);
          } else {
            console.log("上传成功:", data.Location);
          }
        }
      );
    } catch (error) {
      setUploading(false);
      console.error("上传失败:", error);
    }
  };

  return (
    <div>
      <input type="file" onChange={handleFileSelect} />
      <button onClick={uploadFile} disabled={!selectedFile || uploading}>
        {uploading ? "上传中..." : "上传文件"}
      </button>
      {uploading && <div>上传进度: {uploadProgress}%</div>}
    </div>
  );
}

export default FileUpload;
```

## 安全建议

1. **权限最小化**：只授予必要的 COS 权限
2. **路径限制**：使用 `allowed_prefixes` 限制上传路径
3. **文件类型限制**：配置 `allowed_extensions` 限制文件类型
4. **大小限制**：设置合理的 `max_file_size`
5. **时间限制**：设置合适的临时密钥有效期
6. **日志监控**：定期检查上传日志，发现异常行为

## 故障排除

### 1. 常见错误

**错误**：`请先安装腾讯云 STS SDK`
**解决**：运行 `composer require qcloud_sts/qcloud-sts-sdk`

**错误**：`腾讯云 COS 配置未找到`
**解决**：检查 `config/filesystem.php` 中的 COS 配置

**错误**：`临时密钥获取失败`
**解决**：检查 SecretId 和 SecretKey 是否正确

### 2. 调试方法

1. 检查日志文件：`runtime/log/` 目录下的错误日志
2. 验证配置：确保所有必要的配置项都已设置
3. 测试连接：使用腾讯云控制台测试 COS 连接
4. 权限检查：确认 RAM 用户具有必要的 STS 权限

## 性能优化

1. **缓存机制**：临时密钥会自动缓存，避免频繁请求
2. **并发上传**：支持多文件并发上传
3. **分片上传**：大文件自动使用分片上传
4. **CDN 加速**：配置 CDN 域名加速文件访问

## 更新日志

- **v1.0.0**：初始版本，支持基础临时密钥功能
- **v1.1.0**：增加缓存机制和配置优化
- **v1.2.0**：添加文件验证和安全增强
- **v1.3.0**：完善错误处理和日志记录
