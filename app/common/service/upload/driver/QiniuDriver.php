<?php

namespace app\common\service\upload\driver;

use app\admin\service\UploadConfigService;
use League\Flysystem\AdapterInterface;
use Overtrue\Flysystem\Qiniu\QiniuAdapter;
use think\filesystem\Driver;

class QiniuDriver extends Driver
{
    protected function createAdapter(): AdapterInterface
    {
        // 优先从数据库配置获取七牛云配置
        $config = UploadConfigService::getDriverConfig('qiniu');

        // 如果数据库没有配置，回退到文件配置
        if (empty($config)) {
            $config = config('filesystem.disks.qiniu');
        }

        return new QiniuAdapter(
            $config['access_key'],
            $config['secret_key'],
            $config['bucket'],
            $config['domain']
        );
    }

    /**
     * 获取文件访问地址
     *
     * @param string $path
     * @return string
     */
    public function url(string $path): string
    {
        if (isset($this->config['domain'])) {
            return $this->concatPathToUrl($this->config['domain'], $path);
        }
        return $path;
    }
}
