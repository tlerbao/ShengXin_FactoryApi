<?php

namespace app\admin\entity\develop;

use app\common\support\AndyEntity;
use app\common\model\UserSession as UserSessionModel;
use app\common\enums\UserSessionLogoutType;
use app\common\enums\UserSessionDeviceType;
use thans\jwt\facade\JWTAuth;

class UserSession extends AndyEntity
{
    /**
     * 创建会话记录
     */
    public static function createSession(int $userId, string $guard, string $tokenId, string $token, array $extraData = []): UserSessionModel
    {
        $request = request();
        $ttl = config('jwt.ttl', 3600 * 24 * 7);

        return UserSessionModel::create([
            'user_id' => $userId,
            'guard' => $guard,
            'token_id' => $tokenId,
            'token' => $token, // 存储完整的JWT token
            'token_hash' => hash('sha256', $token),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent', ''),
            'device_type' => $extraData['device_type'] ?? UserSessionDeviceType::WEB->value,
            'login_time' => time(),
            'last_active_time' => time(),
            'expires_at' => time() + $ttl,
            'is_active' => true,
        ]);
    }

    /**
     * 根据token查找会话
     */
    public static function findByToken(string $token): ?UserSessionModel
    {
        $tokenHash = hash('sha256', $token);
        return UserSessionModel::where('token_hash', $tokenHash)
            ->where('is_active', true)
            ->where('expires_at', '>', time())
            ->find();
    }

    /**
     * 根据token ID查找会话
     */
    public static function findByTokenId(string $tokenId): ?UserSessionModel
    {
        return UserSessionModel::where('token_id', $tokenId)
            ->where('is_active', true)
            ->where('expires_at', '>', time())
            ->find();
    }

    /**
     * 获取用户的活跃会话
     */
    public static function getUserActiveSessions(int $userId, string $guard = null)
    {
        $query = UserSessionModel::with('user')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->where('expires_at', '>', time());

        if ($guard) {
            $query->where('guard', $guard);
        }

        return $query->order('last_active_time', 'desc')->select();
    }

    /**
     * 下线会话
     */
    public static function logoutSessions($tokenIds, UserSessionLogoutType $logoutType = UserSessionLogoutType::NORMAL): int
    {
        if (is_string($tokenIds)) {
            $tokenIds = [$tokenIds];
        }

        $result = UserSessionModel::whereIn('token_id', $tokenIds)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'logout_type' => $logoutType->value,
                'logout_time' => time(),
            ]);

        return is_numeric($result) ? (int)$result : 0;
    }

    /**
     * 强制下线用户的所有会话
     */
    public static function forceLogoutUser(int $userId, string $guard = null, string $excludeTokenId = null): int
    {
        $query = UserSessionModel::where('user_id', $userId)
            ->where('is_active', true);

        if ($guard) {
            $query->where('guard', $guard);
        }

        if ($excludeTokenId) {
            $query->where('token_id', '<>', $excludeTokenId);
        }

        $result = $query->update([
            'is_active' => false,
            'logout_type' => UserSessionLogoutType::FORCED->value,
            'logout_time' => time(),
        ]);

        return is_numeric($result) ? (int)$result : 0;
    }

    /**
     * 更新会话活跃时间
     */
    public static function updateActiveTime(string $tokenId): bool
    {
        return UserSessionModel::where('token_id', $tokenId)
            ->where('is_active', true)
            ->update(['last_active_time' => time()]) > 0;
    }

    /**
     * 清理过期会话
     */
    public static function cleanExpiredSessions(): int
    {
        $result = UserSessionModel::where('expires_at', '<=', time())
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'logout_type' => UserSessionLogoutType::EXPIRED->value,
                'logout_time' => time(),
            ]);

        return is_numeric($result) ? (int)$result : 0;
    }



    /**
     * 获取在线用户列表（使用 setBeforeGetList 形式）
     */
    public function getOnlineUsers(array $filters = [])
    {
        // 清理过期会话
        self::cleanExpiredSessions();

        return $this->setBeforeGetList(function ($query) use ($filters) {
            $query->with('user')
                ->where('is_active', true)
                ->where('expires_at', '>', time());

            // 用户名过滤
            if (!empty($filters['username'])) {
                $query->hasWhere('user', function ($userQuery) use ($filters) {
                    $userQuery->where('username', 'like', '%' . $filters['username'] . '%')
                        ->whereOr('fullname', 'like', '%' . $filters['username'] . '%');
                });
            }

            $query->order('last_active_time', 'desc');
            return $query;
        })->getList();
    }

    /**
     * 获取在线统计信息
     */
    public function getOnlineStatistics(string $guard = 'admin')
    {
        // 清理过期会话
        self::cleanExpiredSessions();

        $query = UserSessionModel::where('is_active', true)
            ->where('expires_at', '>', time())
            ->where('guard', $guard);

        $total = $query->count();

        // 按设备类型统计
        $deviceStats = UserSessionModel::where('is_active', true)
            ->where('expires_at', '>', time())
            ->where('guard', $guard)
            ->group('device_type')
            ->column('count(*) as count, device_type');

        // 今日登录统计
        $todayStart = strtotime('today');
        $todayLogins = UserSessionModel::where('login_time', '>=', $todayStart)
            ->where('guard', $guard)
            ->count();

        return [
            'online_total' => $total,
            'today_logins' => $todayLogins,
            'device_stats' => $deviceStats ?: [],
        ];
    }

    /**
     * 强制下线指定用户会话
     */
    public function forceLogoutSession(string $tokenId): array
    {
        // 查找会话
        $session = self::findByTokenId($tokenId);

        if (!$session) {
            return ['success' => false, 'message' => '会话不存在或已下线'];
        }

        try {
            // 将token加入JWT黑名单
            if (isset($session->token) && $session->token) {
                JWTAuth::invalidate($session->token);
            } else {
                return ['success' => false, 'message' => '会话数据不完整，无法强制下线'];
            }

            // 更新会话状态
            self::logoutSessions($tokenId, UserSessionLogoutType::FORCED);

            return ['success' => true, 'message' => '强制下线成功'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => '强制下线失败：' . $e->getMessage()];
        }
    }

    /**
     * 批量强制下线
     */
    public function batchForceLogout(array $tokenIds): array
    {
        $successCount = 0;
        $errorMessages = [];

        foreach ($tokenIds as $tokenId) {
            try {
                // 查找会话
                $session = self::findByTokenId($tokenId);

                if ($session) {
                    // 将token加入JWT黑名单
                    if (isset($session->token) && $session->token) {
                        try {
                            JWTAuth::invalidate($session->token);
                            $successCount++;
                        } catch (\Exception $e) {
                            $errorMessages[] = "Token {$tokenId}: " . $e->getMessage();
                        }
                    } else {
                        $errorMessages[] = "Token {$tokenId}: 会话数据不完整";
                    }
                }
            } catch (\Exception $e) {
                $errorMessages[] = "Token {$tokenId}: " . $e->getMessage();
            }
        }

        // 批量更新会话状态
        self::logoutSessions($tokenIds, UserSessionLogoutType::FORCED);

        $result = [
            'success_count' => $successCount,
            'total_count' => count($tokenIds),
        ];

        if (!empty($errorMessages)) {
            $result['errors'] = $errorMessages;
        }

        return $result;
    }

    /**
     * 强制下线某用户的所有会话（除当前会话）
     */
    public function forceLogoutUserSessions(int $userId, string $guard = 'admin', string $excludeTokenId = null): array
    {
        // 获取该用户的所有活跃会话
        $sessions = UserSessionModel::where('user_id', $userId)
            ->where('guard', $guard)
            ->where('is_active', true)
            ->when($excludeTokenId, function ($query) use ($excludeTokenId) {
                $query->where('token_id', '<>', $excludeTokenId);
            })
            ->select();

        $count = 0;
        foreach ($sessions as $session) {
            try {
                // 将token加入JWT黑名单
                if (isset($session->token) && $session->token) {
                    JWTAuth::invalidate($session->token);
                    $count++;
                }
            } catch (\Exception) {
                // 记录错误但继续处理
            }
        }

        // 批量更新会话状态
        $affected = self::forceLogoutUser($userId, $guard, $excludeTokenId);

        return [
            'affected_count' => $affected,
            'blacklist_count' => $count,
        ];
    }

    /**
     * 获取用户的会话历史
     */
    public function getUserSessions(int $userId, string $guard = 'admin', bool $onlyActive = false, array $pagination = [])
    {
        $query = UserSessionModel::with('user')
            ->where('user_id', $userId)
            ->where('guard', $guard);

        if ($onlyActive) {
            $query->where('is_active', true)
                ->where('expires_at', '>', time());
        }

        return $query->order('created_at', 'desc')
            ->paginate([
                'list_rows' => $pagination['limit'] ?? 15,
                'page' => $pagination['page'] ?? 1
            ]);
    }

    /**
     * 清理过期会话记录
     */
    public function cleanExpired(): int
    {
        return self::cleanExpiredSessions();
    }
}
