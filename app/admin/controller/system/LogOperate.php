<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\LogOperate as LogOperateEntity;
use app\Request;

/**
 * @property LogOperateEntity $entity
 */
class LogOperate extends AdminController
{

    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new LogOperateEntity();
    }

    /**
     * 清理过期日志
     */
    public function clean(Request $request)
    {
        $days = $request->param('days', 30);

        if ($days < 1) {
            return $this->error('天数必须大于0');
        }

        $count = $this->entity->cleanExpiredLogs($days);

        return $this->success(true, '清理完成');
    }
}
