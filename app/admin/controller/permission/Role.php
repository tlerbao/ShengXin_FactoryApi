<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\admin\entity\permission\Role as RoleEntity;

/**
 * @property RoleEntity $entity
 */
class Role extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new RoleEntity();
    }

    public function index()
    {
        $list = $this->entity->setBeforeGetList(function ($query) {
            // 如果不是超级管理员，需要限制数据范围
            if (!$this->user()->isSuperAdmin()) {
                // 获取当前用户的所有角色ID
                $userRoleIds = $this->user()->roles()->select()->column('id');

                if (!empty($userRoleIds)) {
                    // 获取这些角色及其所有子角色的ID
                    $allRoleIds = array_merge($userRoleIds, $this->entity->getAllChildren($userRoleIds, true));

                    // 限制查询范围：只能查看用户所属角色及其子角色
                    $query->where('id', 'in', $allRoleIds);
                } else {
                    // 如果用户没有任何角色，则不允许查看任何角色
                    $query->where('id', 0);
                }
            }
            // 超级管理员可以查看所有角色
            return $query;
        })->getList()->each(function ($item) {
            $item->setAttr('permissions', $item->permissions()->select()->column('id'));
            $item->setAttr('departments', $item->departments()->select()->column('id'));
        });

        return $this->success($list->toTree());
    }
}
