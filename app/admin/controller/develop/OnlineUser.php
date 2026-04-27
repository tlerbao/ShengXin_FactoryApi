<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\admin\entity\develop\UserSession as UserSessionEntity;
use thans\jwt\facade\JWTAuth;

/**
 * @property UserSessionEntity $entity
 */
class OnlineUser extends AdminController
{
    /**
     * 初始化
     */
    public function initialize(): void
    {
        $this->entity = new UserSessionEntity();
    }

    /**
     * 获取在线用户列表
     */
    public function index()
    {
        return $this->success($this->entity->getOnlineUsers($this->request->param()));
    }

    /**
     * 获取在线统计信息
     */
    public function statistics()
    {
        $guard = $this->request->get('guard', 'admin');
        $statistics = $this->entity->getOnlineStatistics($guard);
        return $this->success($statistics);
    }

    /**
     * 强制下线指定用户会话
     */
    public function forceLogout()
    {
        $tokenId = $this->request->post('token_id');
        if (!$tokenId) {
            return $this->error('缺少token_id参数');
        }

        $result = $this->entity->forceLogoutSession($tokenId);

        if ($result['success']) {
            return $this->success($result['message']);
        } else {
            return $this->error($result['message']);
        }
    }

    /**
     * 批量强制下线
     */
    public function batchForceLogout()
    {
        $tokenIds = $this->request->post('token_ids');
        if (!$tokenIds || !is_array($tokenIds)) {
            return $this->error('缺少token_ids参数或格式错误');
        }

        $result = $this->entity->batchForceLogout($tokenIds);
        return $this->success($result, "批量下线完成，成功 {$result['success_count']} 个");
    }

    /**
     * 强制下线某用户的所有会话（除当前会话）
     */
    public function forceLogoutUser()
    {
        $userId = $this->request->post('user_id');
        $guard = $this->request->post('guard', 'admin');

        if (!$userId) {
            return $this->error('缺少user_id参数');
        }

        // 获取当前用户的token ID（排除当前会话）
        $currentTokenId = null;
        try {
            $payload = JWTAuth::auth();
            $currentTokenId = $payload['jti'] ?? null;
        } catch (\Exception) {
            // 忽略异常，可能是管理员操作
        }

        $result = $this->entity->forceLogoutUserSessions($userId, $guard, $currentTokenId);
        return $this->success($result, "已强制下线 {$result['affected_count']} 个会话");
    }

    /**
     * 获取用户的会话历史
     */
    public function userSessions()
    {
        $userId = $this->request->get('user_id');
        $guard = $this->request->get('guard', 'admin');
        $onlyActive = $this->request->get('only_active', false);

        if (!$userId) {
            return $this->error('缺少user_id参数');
        }

        $pagination = [
            'limit' => $this->request->get('limit', 15),
            'page' => $this->request->get('page', 1)
        ];

        $sessions = $this->entity->getUserSessions($userId, $guard, $onlyActive, $pagination);
        return $this->success($sessions);
    }

    /**
     * 清理过期会话记录
     */
    public function cleanExpired()
    {
        $count = $this->entity->cleanExpired();
        return $this->success(['cleaned_count' => $count], "已清理 {$count} 个过期会话");
    }
}
