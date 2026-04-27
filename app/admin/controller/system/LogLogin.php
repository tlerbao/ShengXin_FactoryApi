<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\LogLogin as LogLoginEntity;

/**
 * @property LogLoginEntity $entity
 */
class LogLogin extends AdminController
{
    public function initialize()
    {
        $this->entity = new LogLoginEntity();
    }

    /**
     * 获取登录日志详情
     */
    public function read($id)
    {
        $info = $this->entity->with('user')->find($id);

        if (!$info) {
            return $this->error('记录不存在');
        }

        return $this->success($info);
    }

    /**
     * 获取统计数据
     */
    public function statistics()
    {
        $params = $this->request->param();
        $statistics = $this->entity->getStatistics($params);

        return $this->success($statistics);
    }

    /**
     * 获取用户登录历史
     */
    public function userHistory()
    {
        $userId = $this->request->param('user_id');
        $limit = $this->request->param('limit', 10);

        if (!$userId) {
            return $this->error('用户ID不能为空');
        }

        $history = $this->entity->getUserLoginHistory($userId, $limit);

        return $this->success($history);
    }

    /**
     * 获取失败登录统计
     */
    public function failureStatistics()
    {
        $failureStats = $this->entity->getFailureStatistics();

        return $this->success($failureStats);
    }

    /**
     * 获取IP登录统计
     */
    public function ipStatistics()
    {
        $limit = $this->request->param('limit', 10);
        $ipStats = $this->entity->getIpStatistics($limit);

        return $this->success($ipStats);
    }

    /**
     * 检查异常登录
     */
    public function checkAbnormal()
    {
        $userId = $this->request->param('user_id');

        if (!$userId) {
            return $this->error('用户ID不能为空');
        }

        $abnormalSigns = $this->entity->checkAbnormalLogin($userId);

        return $this->success($abnormalSigns);
    }

    /**
     * 批量删除登录日志
     */
    public function batchDelete()
    {
        $ids = $this->request->param('ids');

        if (empty($ids)) {
            return $this->error('请选择要删除的记录');
        }

        $count = $this->entity->whereIn('id', $ids)->delete();

        return $this->success(['count' => $count], '删除成功');
    }

    /**
     * 清理过期日志
     */
    public function cleanExpired()
    {
        $days = $this->request->param('days', 90);

        if ($days < 1) {
            return $this->error('天数必须大于0');
        }

        $count = $this->entity->cleanExpiredLogs($days);

        return $this->success(['count' => $count], '清理完成');
    }

    /**
     * 导出登录日志
     */
    public function export()
    {
        $params = $this->request->param();

        // 构建查询条件
        $query = $this->entity->buildQuery($params);
        $query->with('user');
        $query->order('login_time desc');

        // 获取数据
        $list = $query->select()->toArray();

        // 处理数据
        $data = [];
        foreach ($list as $item) {
            $data[] = [
                'ID' => $item['id'],
                '用户ID' => $item['user_id'],
                '用户名' => $item['username'],
                '真实姓名' => $item['user']['fullname'] ?? '',
                '登录门面' => $item['guard_text'],
                '登录IP' => $item['login_ip'],
                '浏览器' => $item['browser'],
                '操作系统' => $item['os'],
                '设备类型' => $item['device_type_text'],
                '登录状态' => $item['status_text'],
                '失败原因' => $item['failure_reason'],
                '登录位置' => $item['location'],
                '登录时间' => date('Y-m-d H:i:s', $item['login_time']),
                '创建时间' => date('Y-m-d H:i:s', $item['created_at']),
            ];
        }

        // 返回导出数据
        return $this->success($data, '导出数据获取成功');
    }
}
