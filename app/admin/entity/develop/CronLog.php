<?php

namespace app\admin\entity\develop;

use app\common\support\AndyEntity;

class CronLog extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isPaginate' => true,
            'autoWriteRelations' => ['cron'],
        ];
    }

    /**
     * 清理过期日志
     */
    public function cleanExpiredLogs($days = 30)
    {
        $expireTime = time() - ($days * 24 * 3600);
        $deletedCount = $this->where('created_at', '<', $expireTime)->delete();

        return [
            'deleted_count' => $deletedCount,
            'message' => "已清理 {$deletedCount} 条过期日志",
        ];
    }

    /**
     * 获取执行统计
     */
    public function getExecutionStats($days = 7)
    {
        $startTime = time() - ($days * 24 * 3600);

        $stats = $this->where('created_at', '>=', $startTime)
            ->field('DATE(FROM_UNIXTIME(created_at)) as date, COUNT(*) as total, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as success, SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as failed')
            ->group('date')
            ->order('date ASC')
            ->select()
            ->toArray();

        return $stats;
    }

    /**
     * 获取失败任务统计
     */
    public function getFailedTaskStats($limit = 10)
    {
        return $this->where('status', \app\common\model\CronLog::STATUS_FAILED)
            ->with(['cron'])
            ->order('created_at DESC')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    /**
     * 获取任务执行耗时排行
     */
    public function getConsumingRanking($limit = 10)
    {
        return $this->where('consuming', '>', 0)
            ->with(['cron'])
            ->order('consuming DESC')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    /**
     * 获取服务器执行统计
     */
    public function getServerStats()
    {
        return $this->field('server_ip, COUNT(*) as total, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as success, SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as failed')
            ->group('server_ip')
            ->order('total DESC')
            ->select()
            ->toArray();
    }
}
