<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\model\traits\DepartmentRoleTrait;

class Department extends AndyModel
{
    use DepartmentRoleTrait;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'department',
            'isPaginate' => false,
            'isSoftDelete' => false,
            'asTree' => false,
        ];
    }

    /**
     * 定义与用户的多对多关联
     * 一个部门有多个用户，一个用户可属于多个部门
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_department', 'user_id', 'department_id');
    }
}
