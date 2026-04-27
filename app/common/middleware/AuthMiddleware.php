<?php

namespace app\common\middleware;

use thans\jwt\facade\JWTAuth;
use think\Middleware;
use app\Request;
use think\Response;
use thans\jwt\exception\TokenExpiredException;
use thans\jwt\exception\TokenBlacklistException;
use thans\jwt\exception\TokenInvalidException;
use app\common\exceptions\FailedException;
use app\common\enums\CodeEnum;
use think\facade\Config;
use think\facade\Log;
use app\common\support\AndyAuth;
use app\admin\entity\develop\UserSession as UserSessionEntity;
use thans\jwt\exception\TokenBlacklistGracePeriodException;

class AuthMiddleware extends Middleware
{
    /**
     * 认证门面
     * @var string
     */
    protected $guard = 'default';

    /**
     * 是否自动刷新token
     * @var bool
     */
    protected $autoRefresh = false;

    /**
     * 是否记录日志
     * @var bool
     */
    protected $enableLogging = true;

    /**
     * 构造函数
     * 
     * @param string $guard 认证门面
     * @param bool $autoRefresh 是否自动刷新token
     * @param bool $enableLogging 是否记录日志
     */
    public function __construct(string $guard = 'default', bool $autoRefresh = false, bool $enableLogging = true)
    {
        $this->guard = $guard;
        $this->autoRefresh = $autoRefresh;
        $this->enableLogging = $enableLogging;
    }

    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     * @throws FailedException
     */
    public function handle(Request $request, \Closure $next)
    {
        try {
            // 验证token
            $payload = JWTAuth::auth();

            // 验证门面
            $this->validateGuard($payload, $request);

            // 将payload附加到请求中，方便后续使用
            $request->authPayload = $payload;

            // 根据当前门面加载用户信息
            $this->loadUserByGuard($request);

            // 处理自动刷新token逻辑
            if ($this->autoRefresh) {
                $this->handleTokenRefresh($request);
            }

            // 记录日志
            if ($this->enableLogging) {
                $this->logAuthEvent('认证成功', ['guard' => $this->guard, 'payload' => $payload]);
            }

            $response = $next($request);

            // 处理响应，如果有新token则添加到header
            if (isset($request->newToken)) {
                $response->header(['Authorization' => 'Bearer ' . $request->newToken]);
            }

            return $response;
        } catch (\Exception $e) {
            return $this->handleAuthException($e);
        }
    }

    /**
     * 验证门面权限
     *
     * @param array $payload
     * @param Request $request
     * @throws FailedException
     */
    protected function validateGuard($payload, Request $request)
    {
        // 检查token中的guard是否匹配当前中间件的guard
        $tokenGuard = $payload['guard'] ?? 'default';

        if ($tokenGuard !== $this->guard) {
            if ($this->enableLogging) {
                $this->logAuthEvent('门面验证失败', [
                    'token_guard' => $tokenGuard,
                    'required_guard' => $this->guard
                ]);
            }
            throw new FailedException('无权访问该模块, Guard:' . $tokenGuard, CodeEnum::PERMISSION_FORBIDDEN->value);
        }
    }

    /**
     * 根据当前门面加载用户信息
     *
     * @param Request $request
     */
    protected function loadUserByGuard(Request $request)
    {
        try {
            // 使用 AndyAuth 获取当前门面的用户
            $auth = new AndyAuth();
            $user = $auth->guard($this->guard)->user();

            if (!$user) {
                if ($this->enableLogging) {
                    $this->logAuthEvent('加载用户失败', ['guard' => $this->guard, 'reason' => '用户不存在']);
                }
                return;
            }

            // 统一将用户信息附加到request->user属性上，不再区分不同guard
            $request->user = $user;

            // 更新会话活跃时间
            $this->updateSessionActiveTime($request);

            if ($this->enableLogging) {
                $this->logAuthEvent('用户加载成功', [
                    'guard' => $this->guard,
                    'user_id' => $user->id
                ]);
            }
        } catch (\Exception $e) {
            // 加载用户失败不影响整体流程
            if ($this->enableLogging) {
                $this->logAuthEvent('加载用户失败', [
                    'guard' => $this->guard,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * 更新会话活跃时间
     * 
     * @param Request $request
     */
    protected function updateSessionActiveTime(Request $request)
    {
        try {
            if (isset($request->authPayload) && isset($request->authPayload['jti'])) {
                $tokenId = $request->authPayload['jti'];
                UserSessionEntity::updateActiveTime($tokenId);
            }
        } catch (\Exception $e) {
            // 更新失败不影响正常流程
            if ($this->enableLogging) {
                $this->logAuthEvent('更新会话活跃时间失败', ['error' => $e->getMessage()]);
            }
        }
    }

    /**
     * 处理认证异常
     *
     * @param \Exception $e
     * @return void
     * @throws FailedException
     */
    protected function handleAuthException(\Exception $e)
    {
        if ($this->enableLogging) {
            $this->logAuthEvent('认证失败', ['error' => $e->getMessage(), 'guard' => $this->guard]);
        }

        if ($e instanceof TokenExpiredException) {
            throw new FailedException('登录已过期，请重新登录', CodeEnum::LOGIN_EXPIRED->value);
        }

        if ($e instanceof TokenBlacklistException) {
            throw new FailedException('登录凭证已失效', CodeEnum::LOGIN_BLACKLIST->value);
        }

        if ($e instanceof TokenInvalidException) {
            throw new FailedException('登录凭证无效', CodeEnum::LOST_LOGIN->value);
        }

        if ($e instanceof TokenBlacklistGracePeriodException) {
            throw new FailedException('登录凭证正在失效中，请重新登录', CodeEnum::LOGIN_GRACE_PERIOD->value);
        }

        throw new FailedException('登录验证失败: ' . $e->getMessage(), CodeEnum::LOST_LOGIN->value);
    }

    /**
     * 处理token刷新
     *
     * @param Request $request
     * @return void
     */
    protected function handleTokenRefresh(Request $request)
    {
        try {
            // 检查是否需要刷新token（即将过期）
            $tokenObj = JWTAuth::token();
            $payload = JWTAuth::decode($tokenObj->get());

            // 获取当前时间和过期时间
            $now = time();
            $exp = $payload->get('exp');
            $refreshTTL = Config::get('jwt.ttl') * 0.8; // 当剩余有效期小于80%时刷新

            // 如果token即将过期，刷新token
            if ($exp - $now < $refreshTTL) {
                $token = JWTAuth::refresh();
                $request->newToken = $token;
            }
        } catch (\Exception $e) {
            // 刷新失败不影响正常流程
            if ($this->enableLogging) {
                $this->logAuthEvent('刷新Token失败', ['error' => $e->getMessage()]);
            }
        }
    }

    /**
     * 记录认证事件日志
     *
     * @param string $eventType
     * @param array $data
     * @return void
     */
    protected function logAuthEvent(string $eventType, array $data = [])
    {
        Log::record("JWT认证: {$eventType} " . json_encode($data, JSON_UNESCAPED_UNICODE), 'auth');
    }
}
