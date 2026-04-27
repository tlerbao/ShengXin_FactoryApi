<?php

declare(strict_types=1);

namespace app\common\support;

use app\admin\event\AttachmentEvent;
use app\admin\service\UploadConfigService;
use app\common\exceptions\FailedException;
use app\common\exceptions\ValidateFailedException;
use app\common\service\upload\facade\Filesystem;
use think\exception\ValidateException;
use think\file\UploadedFile;
use think\helper\Str;

/**
 * AndyUpload 文件上传基础类
 * 
 * 提供简单易用的文件上传功能，支持多种存储驱动
 */
class AndyUpload
{
    /**
     * 存储驱动常量定义
     */
    public const OSS = 'oss';         // 阿里云对象存储
    public const QCLOUD = 'cos';      // 腾讯云对象存储
    public const QINIU = 'qiniu';     // 七牛云存储
    public const LOCAL = 'local';     // 本地存储

    /**
     * 当前使用的存储驱动
     * 
     * @var string
     */
    protected string $driver;

    /**
     * 文件存储路径
     * 
     * @var string
     */
    protected string $path = '';

    /**
     * 上传验证规则
     * 
     * @var array
     */
    protected array $validate = [];

    /**
     * 构造函数
     *
     * @param string|null $driver 存储驱动
     * @param string|null $path 存储路径
     */
    public function __construct(?string $driver = null, ?string $path = null)
    {
        // 初始化存储驱动 - 优先从 config 表获取默认驱动
        $this->driver = $driver ?: UploadConfigService::getDefaultDriver();

        // 初始化存储路径
        if ($path) {
            $this->path = $path;
        }
    }

    /**
     * 静态实例化
     * 
     * @param string|null $driver 存储驱动
     * @param string|null $path 存储路径
     * @return self
     */
    public static function instance(?string $driver = null, ?string $path = null): self
    {
        return new static($driver, $path);
    }

    /**
     * 上传单个文件
     * 
     * @param UploadedFile $file 上传文件对象
     * @param string|null $path 存储路径，留空则使用默认路径
     * @return array 返回上传结果
     * @throws FailedException
     */
    public function upload(UploadedFile $file, ?string $path = null): array
    {
        try {
            // 验证文件
            $this->validate($file);

            // 设置存储路径
            $savePath = $path ?: $this->getPath();

            // 执行上传
            $fileName = Filesystem::disk($this->getDriver())->putFile($savePath, $file);

            if (!$fileName) {
                throw new FailedException('文件上传失败');
            }

            // 获取文件访问URL
            $url = $this->getFileUrl($fileName);

            // 上传结果
            $result = [
                'url' => $url,
                'path' => $fileName,
                'filename' => $file->getOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMime(),
                'ext' => $file->getOriginalExtension(),
                'driver' => $this->getDriver()
            ];

            // 触发附件事件
            event(new AttachmentEvent($result));

            return $result;
        } catch (ValidateException $e) {
            throw new ValidateFailedException($e->getMessage());
        } catch (\Exception $e) {
            throw new FailedException($e->getMessage());
        }
    }

    /**
     * 上传多个文件
     * 
     * @param array $files 上传文件数组
     * @param string|null $path 存储路径
     * @return array 返回上传结果数组
     */
    public function uploadMultiple(array $files, ?string $path = null): array
    {
        $results = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $results[] = $this->upload($file, $path);
            }
        }

        return $results;
    }

    /**
     * 验证文件
     * 
     * @param UploadedFile $file 上传文件对象
     * @return bool
     * @throws ValidateException
     */
    protected function validate(UploadedFile $file): bool
    {
        // 如果设置了验证规则则进行验证
        if (!empty($this->validate)) {
            try {
                validate(['file' => $this->validate])->check(['file' => $file]);
            } catch (ValidateException $e) {
                throw new ValidateFailedException($e->getMessage());
            }
        }

        return true;
    }

    /**
     * 获取文件URL
     * 
     * @param string $path 文件路径
     * @return string
     */
    protected function getFileUrl(string $path): string
    {
        return Filesystem::disk($this->getDriver())->url($path);
    }

    /**
     * 设置存储驱动
     * 
     * @param string $driver 存储驱动
     * @return self
     * @throws FailedException
     */
    public function setDriver(string $driver): self
    {
        if (!in_array($driver, [self::OSS, self::QCLOUD, self::QINIU, self::LOCAL])) {
            throw new FailedException(sprintf('不支持的存储驱动 [%s]', $driver));
        }

        $this->driver = $driver;

        return $this;
    }

    /**
     * 获取存储驱动
     * 
     * @return string
     */
    public function getDriver(): string
    {
        return $this->driver;
    }

    /**
     * 设置存储路径
     * 
     * @param string $path 存储路径
     * @return self
     */
    public function setPath(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    /**
     * 获取存储路径
     * 
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * 设置验证规则
     * 
     * @param array $validate 验证规则
     * @return self
     */
    public function setValidate(array $validate): self
    {
        $this->validate = $validate;

        return $this;
    }

    /**
     * 设置图片验证规则
     * 
     * @return self
     */
    public function validateImage(): self
    {
        $this->validate = config('upload.image', [
            'fileSize' => 10 * 1024 * 1024,
            'fileExt' => 'jpg,jpeg,png,gif,bmp,webp',
            'fileMime' => 'image/jpeg,image/png,image/gif,image/bmp,image/webp',
        ]);

        return $this;
    }

    /**
     * 设置文件验证规则
     * 
     * @return self
     */
    public function validateFile(): self
    {
        $this->validate = config('upload.file', [
            'fileSize' => 100 * 1024 * 1024,
            'fileExt' => 'jpg,jpeg,png,gif,bmp,webp,mp4,zip,rar,doc,docx,xls,xlsx,ppt,pptx,pdf,txt,md',
        ]);

        return $this;
    }

    /**
     * 直接保存内容为文件
     * 
     * @param string $content 文件内容
     * @param string $saveName 保存文件名
     * @param string|null $path 存储路径
     * @return array
     * @throws FailedException
     */
    public function saveContent(string $content, string $saveName, ?string $path = null): array
    {
        try {
            $savePath = $path ?: $this->getPath();
            $fileName = trim($savePath, '/') . '/' . $saveName;

            $result = Filesystem::disk($this->getDriver())->put($fileName, $content);

            if ($result === false) {
                throw new FailedException('文件保存失败');
            }

            // 上传结果
            $result = [
                'url' => $this->getFileUrl($fileName),
                'path' => $fileName,
                'filename' => $saveName,
                'size' => strlen($content),
                'mime' => '',  // 内容保存无法自动获取 MIME 类型
                'ext' => pathinfo($saveName, PATHINFO_EXTENSION),
                'driver' => $this->getDriver()
            ];

            // 触发附件事件
            event(new AttachmentEvent($result));

            return $result;
        } catch (\Exception $e) {
            throw new FailedException($e->getMessage());
        }
    }

    /**
     * 获取远程文件并保存
     * 
     * @param string $url 远程文件URL
     * @param string|null $saveName 保存文件名，为空则自动生成
     * @param string|null $path 存储路径
     * @return array
     * @throws FailedException
     */
    public function saveRemote(string $url, ?string $saveName = null, ?string $path = null): array
    {
        try {
            // 获取远程文件内容
            $content = @file_get_contents($url);

            if ($content === false) {
                throw new FailedException('获取远程文件失败');
            }

            // 生成保存文件名
            if (!$saveName) {
                $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
                $saveName = Str::random(40) . ($ext ? ".{$ext}" : '');
            }

            // 保存文件
            return $this->saveContent($content, $saveName, $path);
        } catch (\Exception $e) {
            throw new FailedException($e->getMessage());
        }
    }

    /**
     * 删除文件
     * 
     * @param string $path 文件路径
     * @return bool
     */
    public function delete(string $path): bool
    {
        return Filesystem::disk($this->getDriver())->delete($path);
    }
}
