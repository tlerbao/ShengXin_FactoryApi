<?php

namespace app\admin\middleware;

/**
 * 管理员认证中间件（自动刷新令牌版）
 * 
 * 使用 admin 门面进行认证，自动刷新令牌，并将管理员信息加载到 request 对象中
 */
class AdminAuthRefreshMiddleware extends AdminAuthMiddleware
{
    /**
     * 构造函数
     * 
     * @param bool $enableLogging 是否记录日志
     */
    public function __construct(bool $enableLogging = true)
    {
        // 调用父类构造函数，启用自动刷新令牌
        parent::__construct(true, $enableLogging);
    }
}
