<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\admin\entity\develop\CronLog as CronLogEntity;

/**
 * @property CronLogEntity $entity
 */
class CronLog extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new CronLogEntity();
    }

    /**
     * 清理过期日志
     */
    public function clean()
    {
        $days = $this->request->param('days', 30);

        try {
            $result = $this->entity->cleanExpiredLogs($days);
            return $this->success($result, '日志清理完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }


    /**
     * 获取任务日志列表（按任务ID）
     */
    public function getLogsByCron($cronId)
    {
        return $this->success($this->entity->setBeforeGetList(function ($query) use ($cronId) {
            return $query->where('cron_id', $cronId)->with(['cron']);
        })->getList());
    }
}
