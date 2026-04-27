<?php

namespace app\common\service\upload;

use think\Service;
use app\common\service\upload\Filesystem;

class FilesystemService extends Service
{
    public function register(): void
    {
        // 绑定自定义的Filesystem实现
        $this->app->bind('filesystem', Filesystem::class);
    }
}
