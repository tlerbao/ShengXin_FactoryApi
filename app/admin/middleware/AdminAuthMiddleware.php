<?php

namespace app\admin\middleware;

use app\common\middleware\AuthMiddleware;

/**
 * 管理员认证中间件
 * 
 * 使用 admin 门面进行认证，并自动将管理员信息加载到 request 对象中
 */
class AdminAuthMiddleware extends AuthMiddleware
{
    /**
     * 构造函数
     * 
     * @param bool $autoRefresh 是否自动刷新token
     * @param bool $enableLogging 是否记录日志
     */
    public function __construct(bool $autoRefresh = false, bool $enableLogging = true)
    {
        // 调用父类构造函数，指定使用 admin 门面
        parent::__construct('admin', $autoRefresh, $enableLogging);
    }
}
