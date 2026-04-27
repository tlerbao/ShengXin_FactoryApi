<?php

declare(strict_types=1);

namespace app\common\service\upload\facade;

use think\Facade;

/**
 * @see \app\common\service\upload\Filesystem
 * @mixin \app\common\service\upload\Filesystem
 * @method static \think\filesystem\Driver disk(string $name = null) 获取磁盘实例
 * @method static bool has(string $path) 判断文件是否存在
 * @method static string|false get(string $path) 获取文件内容
 * @method static array|false putFile(string $path, \think\file\UploadedFile $file, string $rule = '') 上传文件
 * @method static string|false putFileAs(string $path, \think\file\UploadedFile $file, string $name, string $rule = '') 指定文件名上传文件
 * @method static bool put(string $path, string $contents) 写入文件
 * @method static string getUrl(string $path) 获取文件访问地址
 * @method static bool delete(string $path) 删除文件
 */
class Filesystem extends Facade
{
    protected static function getFacadeClass()
    {
        return 'filesystem';
    }
}
