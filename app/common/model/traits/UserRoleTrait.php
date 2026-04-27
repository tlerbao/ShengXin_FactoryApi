<?php

namespace app\common\model\traits;

use app\common\model\Role;

/**
 * 用户-角色关联 Trait
 * 
 * 提供用户与角色多对多关联的方法集合
 */
trait UserRoleTrait
{
    /**
     * 定义与角色模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role', 'role_id', 'user_id');
    }

    /**
     * 获取用户所有角色
     * 
     * @return \think\Collection 角色集合
     */
    public function getRoles()
    {
        return $this->roles()->select();
    }

    /**
     * 为用户分配角色
     * 
     * @param array $roles 角色ID数组
     * @param array $extra 中间表额外数据
     * @return boolean 是否成功
     */
    public function attachRoles(array $roles, array $extra = [])
    {
        if (empty($roles)) {
            return true;
        }

        sort($roles);

        return $this->roles()->attach($roles, $extra);
    }

    /**
     * 移除用户角色
     * 
     * @param array $roles 要移除的角色ID数组，为空时移除所有角色
     * @return integer 影响行数
     */
    public function detachRoles(array $roles = []): int
    {
        if (empty($roles)) {
            return $this->roles()->detach();
        }

        return $this->roles()->detach($roles);
    }

    /**
     * 同步用户角色关系（移除旧关联，建立新关联）
     * 
     * @param array $roles 角色ID数组
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncRoles(array $roles, bool $detaching = true)
    {
        return $this->roles()->sync($roles, $detaching);
    }

    /**
     * 检查用户是否拥有指定角色
     *
     * @param int|array $roleId 角色ID或角色ID数组
     * @param bool $requireAll 是否要求用户拥有所有指定角色
     * @return bool
     */
    public function hasRole($roleId, bool $requireAll = false): bool
    {
        $userRoles = $this->getRoles()->column('id');

        if (is_array($roleId)) {
            if ($requireAll) {
                return empty(array_diff($roleId, $userRoles));
            }
            return !empty(array_intersect($roleId, $userRoles));
        }

        return in_array($roleId, $userRoles);
    }

    /**
     * 检查用户是否有任意角色
     *
     * @return bool
     */
    public function hasAnyRole(): bool
    {
        return $this->roles()->count() > 0;
    }

    /**
     * 获取用户所有角色的标识符
     *
     * @return array 角色标识符数组
     */
    public function getRoleIdentifiers(): array
    {
        return $this->getRoles()->column('identify');
    }
}
