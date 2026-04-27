<?php

namespace app\common\model;

use think\Model\Pivot;

class UserDepartment extends Pivot
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'user_department'
        ];
    }

    public function getUserIdsBy($departmentIds = []): array
    {
        return $this->whereIn('department_id', $departmentIds)->column('user_id');
    }

    public function getDepartmentIdsBy($userIds = []): array
    {
        return $this->whereIn('user_id', $userIds)->column('department_id');
    }
}
