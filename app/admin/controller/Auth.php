<?php

namespace app\admin\controller;

use app\admin\controller\AdminController;
use app\common\support\AndyAuth;
use app\common\enums\UserSessionLogoutType;
use app\common\enums\UserSessionDeviceType;
use app\admin\entity\develop\UserSession as UserSessionEntity;
use thans\jwt\facade\JWTAuth;

class Auth extends AdminController
{
    /**
     * 登录
     */
    public function login(AndyAuth $auth)
    {
        $credentials = $this->request->post();

        try {
            // 设置使用 admin 门面，并进行登录尝试
            $token = $auth->guard('admin')->username('username')->attempt($credentials);
            $user = $auth->user();

            // 记录用户会话
            $this->recordUserSession($user, $token, 'admin');

            // 执行登录后操作
            $this->afterLogin($auth);

            return $this->success([
                'token' => $token,
                'user' => $user,
            ], '登录成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 记录用户会话
     */
    private function recordUserSession($user, string $token, string $guard): void
    {
        try {
            $payload = JWTAuth::setToken($token)->getPayload();

            // 处理不同类型的payload
            if (is_array($payload)) {
                $tokenId = $payload['jti'] ?? null;
            } else {
                $tokenId = $payload->get('jti');
            }

            if ($tokenId) {
                // 创建会话记录
                UserSessionEntity::createSession(
                    $user->id,
                    $guard,
                    $tokenId,
                    $token,
                    [
                        'device_type' => $this->detectDeviceType()
                    ]
                );
            }
        } catch (\Exception $e) {
            // 记录会话失败不影响登录流程
            \think\facade\Log::error('记录用户会话失败: ' . $e->getMessage());
        }
    }

    /**
     * 检测设备类型
     */
    private function detectDeviceType(): string
    {
        $userAgent = request()->header('User-Agent', '');
        return UserSessionDeviceType::detectFromUserAgent($userAgent)->value;
    }

    public function afterLogin(AndyAuth $auth)
    {
        $user = $auth->user();
        $user->last_login_ip = request()->ip();
        $user->last_login_time = time();
        $user->save();
    }

    /**
     * 退出登录
     */
    public function logout(AndyAuth $auth)
    {
        try {
            // 尝试获取当前token信息
            $tokenId = null;
            try {
                $payload = JWTAuth::auth();
                $tokenId = $payload['jti'] ?? null;
            } catch (\Exception $e) {
                // Token已失效的情况，记录日志但不阻止退出流程
                \think\facade\Log::info('Logout with invalid token: ' . $e->getMessage());
            }

            // 更新会话状态（如果能获取到tokenId）
            if ($tokenId) {
                UserSessionEntity::logoutSessions($tokenId, UserSessionLogoutType::NORMAL);
            }

            // 尝试执行guard logout（可能会失败，但不影响整体流程）
            try {
                $auth->guard('admin')->logout();
            } catch (\Exception $e) {
                // Guard logout失败也记录日志但不阻止
                \think\facade\Log::info('Guard logout failed: ' . $e->getMessage());
            }

            return $this->success('退出成功');
        } catch (\Exception $e) {
            // 即使出现异常，也返回成功，因为退出操作的本质是清理状态
            \think\facade\Log::error('Logout error: ' . $e->getMessage());
            return $this->success('退出成功');
        }
    }

    /**
     * 获取当前登录用户信息
     */
    public function info(AndyAuth $auth)
    {
        $user = $auth->user();
        if (!$user) {
            return $this->error('获取用户信息失败');
        }
        return $this->success($user, '获取成功');
    }

    /**
     * 刷新token
     */
    public function refreshToken(AndyAuth $auth)
    {
        try {
            // 获取旧token信息
            $oldPayload = JWTAuth::auth();
            $oldTokenId = $oldPayload['jti'] ?? null;

            $newToken = $auth->guard('admin')->refresh();

            // 更新会话记录
            if ($oldTokenId) {
                // 获取新token信息
                $newPayload = JWTAuth::setToken($newToken)->getPayload();

                // 处理不同类型的payload
                if (is_array($newPayload)) {
                    $newTokenId = $newPayload['jti'] ?? null;
                } else {
                    $newTokenId = $newPayload->get('jti');
                }

                if ($newTokenId) {
                    // 下线旧会话，创建新会话
                    UserSessionEntity::logoutSessions($oldTokenId, UserSessionLogoutType::NORMAL);

                    $user = $auth->user();
                    $this->recordUserSession($user, $newToken, 'admin');
                }
            }

            return $this->success(['token' => $newToken], 'Token刷新成功');
        } catch (\Exception $e) {
            return $this->error('Token刷新失败: ' . $e->getMessage());
        }
    }
}
