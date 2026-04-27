<?php

namespace app\common\model;

use app\common\support\AndyModel;

class LogLogin extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'log_login',
            'isSoftDelete' => false,
            'searchable' => [
                'user_id' => '=',
                'guard' => '=',
                'username' => 'like',
                'login_ip' => 'like',
                'browser' => 'like',
                'os' => 'like',
                'status' => '=',
                'failure_reason' => 'like',
                'location' => 'like',
                'device_type' => 'like',
                'login_time' => 'between',
                'created_at' => 'between',
            ],
        ];
    }

    protected $field = [
        'id',
        'user_id',
        'guard',
        'username',
        'login_ip',
        'browser',
        'os',
        'login_time',
        'status',
        'failure_reason',
        'location',
        'device_type',
        'created_at',
    ];

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] ? '成功' : '失败';
    }

    /**
     * 获取格式化的登录时间
     */
    public function getLoginTimeTextAttr($value, $data)
    {
        return $data['login_time'] ? date('Y-m-d H:i:s', $data['login_time']) : '';
    }

    /**
     * 获取格式化的创建时间
     */
    public function getCreatedAtTextAttr($value, $data)
    {
        return $data['created_at'] ? date('Y-m-d H:i:s', $data['created_at']) : '';
    }

    /**
     * 获取设备类型文本
     */
    public function getDeviceTypeTextAttr($value, $data)
    {
        $deviceTypes = [
            'desktop' => '桌面端',
            'mobile' => '移动端',
            'tablet' => '平板端',
            'unknown' => '未知设备',
        ];

        return $deviceTypes[$data['device_type']] ?? $data['device_type'];
    }

    /**
     * 获取门面文本
     */
    public function getGuardTextAttr($value, $data)
    {
        $guards = [
            'admin' => '管理后台',
            'api' => 'API接口',
            'web' => '前台网站',
        ];

        return $guards[$data['guard']] ?? $data['guard'];
    }
}
