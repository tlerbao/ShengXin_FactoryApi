<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;
use app\admin\entity\permission\Permission as PermissionEntity;
use app\admin\entity\permission\Role as RoleEntity;
use app\common\support\AndyModelCollection;

class Permission implements OptionInterface
{
    public function get()
    {
        $roleId = request()->get('roleId');

        $permissionEntity = app(PermissionEntity::class);

        if ($roleId) {
            $role = app(RoleEntity::class)->find($roleId);
            if ($role && $role->permissions) {
                $ids = $role->permissions()->select()->column('id');
                /** @var AndyModelCollection $collection */
                $collection = $permissionEntity->whereIn('id', $ids)->order('sort asc')->select();
            }
        } else {
            /** @var AndyModelCollection $collection */
            $collection = $permissionEntity->order('sort asc')->select();
        }

        return $collection->toTree();
    }
}
