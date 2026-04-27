<?php

namespace app\common\service\upload\driver;

use app\admin\service\UploadConfigService;
use League\Flysystem\AdapterInterface;
use Overtrue\Flysystem\Cos\CosAdapter;
use think\filesystem\Driver;

class CosDriver extends Driver
{

    protected function createAdapter(): AdapterInterface
    {
        // 优先从数据库配置获取 COS 配置
        $config = UploadConfigService::getDriverConfig('cos');

        // 如果数据库没有配置，回退到文件配置
        if (empty($config)) {
            $config = \config('filesystem.disks.cos');
        }

        return new CosAdapter($config);
    }

    /**
     * 获取文件访问地址
     *
     * @param string $path
     * @return string
     */
    public function url(string $path): string
    {
        if (isset($this->config['cdn'])) {
            return $this->concatPathToUrl($this->config['cdn'], $path);
        }
        return $path;
    }
}
