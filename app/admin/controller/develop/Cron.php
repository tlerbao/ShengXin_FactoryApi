<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\admin\entity\develop\Cron as CronEntity;

/**
 * @property CronEntity $entity
 */
class Cron extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new CronEntity();
    }

    public function index()
    {
        return $this->success($this->entity->setBeforeGetList(function ($query) {
            return $query->withoutField('last_output,last_error');
        })->getList());
    }

    /**
     * 手动执行任务
     */
    public function execute()
    {
        try {
            $result = $this->entity->execute($this->request->param('id'));
            return $this->success($result, '任务执行成功');
        } catch (\Exception $e) {
            return $this->error('任务执行失败：' . $e->getMessage());
        }
    }

    /**
     * 批量执行任务
     */
    public function executeBatch()
    {
        $ids = $this->request->param('ids');

        try {
            $result = $this->entity->executeBatch($ids);
            return $this->success($result, '批量执行完成');
        } catch (\Exception $e) {
            return $this->error('批量执行失败：' . $e->getMessage());
        }
    }


    /**
     * 重置任务统计信息
     */
    public function resetStats()
    {
        return $this->success($this->entity->resetStats($this->request->param('id')));
    }
}
