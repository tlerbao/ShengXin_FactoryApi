<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\enums\CronEnums;

/**
 * 定时任务执行日志模型
 */
class CronLog extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isSoftDelete' => false,
            'field' => [
                'id',
                'cron_id',
                'command',
                'start_at',
                'end_at',
                'consuming',
                'status',
                'output',
                'error_message',
                'server_ip',
                'created_at',
            ],
            'append' => ['status_text'],
            'type' => [
                'start_at' => 'datetime',
                'end_at' => 'datetime',
            ],
            'searchable' => ['command' => 'like', 'error_message' => 'like', 'cron_id' => '='],
            'sortField' => 'created_at',
            'sortDesc' => true,
        ];
    }

    /**
     * 关联定时任务
     */
    public function cron()
    {
        return $this->belongsTo(Cron::class, 'cron_id', 'id');
    }
}
