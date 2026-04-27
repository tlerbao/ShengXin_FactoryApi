<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\enums\CronEnums;

/**
 * 定时任务模型
 */
class Cron extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isSoftDelete' => true,
            'defaultSoftDelete' => null,
            'field' => [
                'id',
                'name',
                'command',
                'cron_expression',
                'timezone',
                'status',
                'is_overlapping',
                'timeout',
                'retry_times',
                'last_run_at',
                'next_run_at',
                'run_count',
                'success_count',
                'failed_count',
                'last_output',
                'last_error',
                'description',
                'creator_id',
                'creator_type',
                'created_at',
                'updated_at',
            ],
            'type' => [
                'last_run_at' => 'datetime',
                'next_run_at' => 'datetime',
            ],
            'searchable' => ['name' => 'like', 'command' => 'like', 'description' => 'like'],
            'sortField' => 'created_at',
            'sortDesc' => true,
        ];
    }



    /**
     * 关联任务日志
     */
    public function logs()
    {
        return $this->hasMany(CronLog::class, 'cron_id', 'id');
    }

    /**
     * 关联创建者
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }
}
