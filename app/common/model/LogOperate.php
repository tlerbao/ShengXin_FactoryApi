<?php

namespace app\common\model;

use app\common\support\AndyModel;

class LogOperate extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'log_operate',
            'isSoftDelete' => false,
            'searchable' => [
                'module' => 'like',
                'operate' => 'like',
                'route' => 'like',
                'ip' => 'like',
                'creator_id' => '=',
                'method' => '=',
                'description' => 'like',
                'status' => '=',
                'http_code' => '=',
                'created_at' => 'between',
                'start_at' => 'between',
            ],
        ];
    }

    protected $field = [
        'id',
        'module',
        'operate',
        'route',
        'params',
        'ip',
        'creator_id',
        'method',
        'description',
        'status',
        'error_message',
        'http_code',
        'start_at',
        'time_taken',
        'created_at',
    ];

    /**
     * 关联创建者
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] ? '成功' : '失败';
    }

    /**
     * 获取格式化的参数
     */
    public function getParamsAttr($value, $data): array
    {
        if (empty($data['params'])) {
            return [];
        }
        $decoded = json_decode($data['params'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * 设置参数
     */
    public function setParamsAttr($value)
    {
        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    /**
     * 获取格式化的创建时间
     */
    public function getCreatedAtTextAttr($value, $data)
    {
        return $data['created_at'] ? date('Y-m-d H:i:s', $data['created_at']) : '';
    }

    /**
     * 获取格式化的开始时间
     */
    public function getStartAtTextAttr($value, $data)
    {
        return $data['start_at'] ? date('Y-m-d H:i:s', $data['start_at']) : '';
    }

    /**
     * 获取格式化的耗时
     */
    public function getTimeTakenTextAttr($value, $data)
    {
        return $data['time_taken'] . 'ms';
    }
}
