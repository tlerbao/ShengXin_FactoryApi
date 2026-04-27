<?php

namespace app\common\model;

use app\common\model\traits\UserDepartmentTrait;
use app\common\model\traits\UserJobTrait;
use app\common\model\traits\UserRoleTrait;
use app\common\support\AndyModel;
use app\common\model\Role;

class User extends AndyModel
{
    use UserJobTrait;
    use UserRoleTrait;
    use UserDepartmentTrait;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'hidden' =>  ['password'],
            'autoWriteRelations' => ['jobs', 'roles', 'departments'],
            'searchable' => [
                'username' => 'like',
                'fullname' => 'like',
                'mobile' => 'like',
                'status' => '=',
            ],
        ];
    }


    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    public function isSuperAdmin()
    {
        return in_array($this->{$this->getPk()}, config('andy.super_admin'));
    }

    /**
     * 是否大自然总部账号（identify = nature）
     */
    public function isNature(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }
        if (method_exists($this, 'getRoleIdentifiers')) {
            $roles = $this->getRoleIdentifiers();
            return in_array('nature', $roles, true);
        }
        $roleIdentify = $this->belongsToMany(Role::class, 'user_role', 'role_id', 'user_id')
            ->column('identify');
        return in_array('nature', $roleIdentify, true);
    }

    /**
     * 是否经销商账号
     */
    public function isDealer(): bool
    {
        // 超管不按经销商处理
        if ($this->isSuperAdmin()) {
            return false;
        }

        // 绑定经销商即视为经销商
        if (!empty($this->dealer_id)) {
            return true;
        }

        // 角色标识判断
        if (method_exists($this, 'getRoleIdentifiers')) {
            $roles = $this->getRoleIdentifiers();
            if (in_array('dealer', $roles, true)) {
                return true;
            }
        }

        // 兜底：查询角色关联
        $roleIdentify = $this->belongsToMany(Role::class, 'user_role', 'role_id', 'user_id')
            ->column('identify');

        return in_array('dealer', $roleIdentify, true);
    }

    /**
     * 获取绑定的经销商ID
     */
    public function dealerId(): int
    {
        return (int)($this->dealer_id ?? 0);
    }
}
