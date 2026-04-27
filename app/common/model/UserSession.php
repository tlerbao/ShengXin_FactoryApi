<?php

namespace app\common\model;

use app\common\support\AndyModel;

class UserSession extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'user_session',
            'isSoftDelete' => false,
            'searchable' => [
                'user_id' => '=',
                'username' => 'like',
                'guard' => '=',
                'ip_address' => 'like',
            ],
            'sortField' => 'last_active_time',
            'sortDesc' => true,
        ];
    }

    /**
     * 关联用户模型
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
