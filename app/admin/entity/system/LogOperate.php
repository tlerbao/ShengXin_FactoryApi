<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;

class LogOperate extends AndyEntity
{
    /**
     * 清理过期日志
     * @param int $days 
     * @return int 
     */
    public function cleanExpiredLogs(int $days = 30): int
    {
        $expiredTime = time() - ($days * 24 * 60 * 60);
        return $this->where('created_at', '<', $expiredTime)->delete();
    }
}
