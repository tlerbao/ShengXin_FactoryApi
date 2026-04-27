<?php

declare(strict_types=1);

namespace app;

use app\common\service\upload\Filesystem;
use app\common\support\AndyQuery;
use think\Service;

/**
 * 应用服务类
 */
class AppService extends Service
{
    public function register()
    {
        // 服务注册
        // 注册路由
        $this->registerModuleRoutes();

        // 注册 Query，支持扩展
        $this->registerQuery();

        // 注册事件
        $this->registerModuleEvents();
    }

    public function boot()
    {
        // 服务启动
    }

    protected function registerModuleRoutes(): void
    {
        $this->loadModuleFiles('route.php', function ($file) {
            // 加载模块路由文件
            $this->loadRoutesFrom($file);
        });
    }

    protected function registerQuery(): void
    {
        $connections = $this->app->config->get('database.connections');

        // 支持多数据库配置注入 Query
        foreach ($connections as &$connection) {
            $connection['query'] = AndyQuery::class;
        }

        $this->app->config->set([
            'connections' => $connections
        ], 'database');
    }

    /**
     * 注册各模块事件
     */
    protected function registerModuleEvents(): void
    {
        $this->loadModuleFiles('event.php', function ($file) {
            // 加载event配置文件
            $events = include $file;

            if (is_array($events) && !empty($events)) {
                // 批量注册事件
                $this->app->event->listenEvents($events);
            }
        });
    }

    /**
     * 加载模块中的指定文件并执行回调
     * 
     * @param string $fileName 要加载的文件名
     * @param callable $callback 文件存在时执行的回调
     * @return void
     */
    private function loadModuleFiles(string $fileName, callable $callback): void
    {
        // 获取app目录下的所有模块
        $modules = glob($this->app->getAppPath() . '*', GLOB_ONLYDIR);

        foreach ($modules as $module) {
            // 检查模块是否有指定的配置文件
            $file = $module . DIRECTORY_SEPARATOR . $fileName;

            if (file_exists($file)) {
                // 执行回调处理文件
                call_user_func($callback, $file);
            }
        }
    }
}
