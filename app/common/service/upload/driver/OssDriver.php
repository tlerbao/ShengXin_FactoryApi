<?php

namespace app\common\service\upload\driver;

use app\admin\service\UploadConfigService;
use League\Flysystem\AdapterInterface;
use Iidestiny\Flysystem\Oss\OssAdapter;
use Iidestiny\Flysystem\Oss\Plugins\FileUrl;
use think\filesystem\Driver;

class OssDriver extends Driver
{

    protected function createAdapter(): AdapterInterface
    {
        // 优先从数据库配置获取阿里云OSS配置
        $config = UploadConfigService::getDriverConfig('aliyun_oss');

        // 如果数据库没有配置，回退到文件配置
        if (empty($config)) {
            $config = \config('filesystem.disks.oss');
        }

        return new OssAdapter(
            $config['access_key'],
            $config['secret_key'],
            $config['end_point'],
            $config['bucket'],
            $config['is_cname'],
            $config['prefix']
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
        if (isset($this->config['end_point'])) {
            $endpoint = $this->config['end_point'];
            $bucket = $this->config['bucket'];
            $isCname = $this->config['is_cname'];

            if ($isCname) {
                return $this->concatPathToUrl('https://' . $endpoint, $path);
            }

            return $this->concatPathToUrl('https://' . $bucket . '.' . $endpoint, $path);
        }
        return $path;
    }
}
