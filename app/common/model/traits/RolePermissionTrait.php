<?php

namespace app\common\model\traits;

use app\common\model\Permission;

/**
 * 角色-权限关联 Trait
 * 
 * 提供角色与权限菜单多对多关联的方法集合
 */
trait RolePermissionTrait
{
    /**
     * 定义与权限模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission', 'permission_id', 'role_id');
    }

    /**
     * 获取角色关联的所有权限
     * 
     * @return \think\Collection 权限集合
     */
    public function getPermissions()
    {
        return $this->permissions()->select();
    }

    /**
     * 为角色分配权限
     * 
     * @param array $permissions 权限ID数组
     * @param array $extra 中间表额外数据
     * @return boolean 是否成功
     */
    public function attachPermissions(array $permissions, array $extra = [])
    {
        if (empty($permissions)) {
            return true;
        }

        sort($permissions);

        return $this->permissions()->attach($permissions, $extra);
    }

    /**
     * 移除角色权限关联
     * 
     * @param array $permissions 要移除的权限ID数组，为空时移除所有权限
     * @return integer 影响行数
     */
    public function detachPermissions(array $permissions = []): int
    {
        if (empty($permissions)) {
            return $this->permissions()->detach();
        }

        return $this->permissions()->detach($permissions);
    }

    /**
     * 同步角色权限关系（移除旧关联，建立新关联）
     * 
     * @param array $permissions 权限ID数组
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncPermissions(array $permissions, bool $detaching = true)
    {
        return $this->permissions()->sync($permissions, $detaching);
    }

    /**
     * 检查角色是否拥有指定权限
     *
     * @param int|array $permissionId 权限ID或权限ID数组
     * @param bool $requireAll 是否要求角色拥有所有指定权限
     * @return bool
     */
    public function hasPermission($permissionId, bool $requireAll = false): bool
    {
        $rolePermissions = $this->getPermissions()->column('id');

        if (is_array($permissionId)) {
            if ($requireAll) {
                return empty(array_diff($permissionId, $rolePermissions));
            }
            return !empty(array_intersect($permissionId, $rolePermissions));
        }

        return in_array($permissionId, $rolePermissions);
    }

    /**
     * 检查角色是否有任意权限
     *
     * @return bool
     */
    public function hasAnyPermission(): bool
    {
        return $this->permissions()->count() > 0;
    }

    /**
     * 获取角色关联的所有权限标识
     *
     * @return array 权限标识数组
     */
    public function getPermissionMarks(): array
    {
        return $this->getPermissions()->column('permission_mark');
    }
}
