<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\model\traits\RoleDepartmentTrait;
use app\common\model\traits\RolePermissionTrait;

class Role extends AndyModel
{
    use RoleDepartmentTrait, RolePermissionTrait;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'role',
            'isPaginate' => false,
            'searchable' => [
                'role_name' => 'like',
                'identify' => 'like',
            ],
            'asTree' => false,
            'autoWriteRelations' => [
                'permissions',
                'departments'
            ]
        ];
    }

    /**
     * 角色与用户的多对多关联
     * @return \think\model\relation\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_role', 'user_id', 'role_id');
    }
}
