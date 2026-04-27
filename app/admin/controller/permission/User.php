<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\admin\entity\permission\User as UserEntity;
use app\common\enums\CodeEnum;
use app\common\exceptions\FailedException;
use app\common\model\UserDepartment;
use app\admin\entity\permission\Department;
use app\common\model\User as UserModel;
use app\common\model\Role;

/**
 * @property UserEntity $entity
 */
class User extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new UserEntity();
    }

    public function index()
    {
        return $this->success(
            $this->entity->setBeforeGetList(function ($query) {
                if (!$this->user()->isSuperAdmin()) {
                    $query = $query->whereNotIn('id', config('andy.super_admin'));
                }
                $query = $query->with(['jobs', 'departments', 'roles']);
                $departmentId = request()->get('department_id');
                if ($departmentId) {
                    $userIds = (new UserDepartment())->getUserIdsBy(
                        (new Department())->getAllChildren([$departmentId], true)
                    );
                    $query = $query->whereIn('id', $userIds);
                }
                return $query;
            })->getList()
        );
    }

    public function read($id)
    {
        return $this->success($this->entity->setAfterFirstBy(function ($model) {
            $model->setAttr('department_ids', $model->departments->column('id'));
            return $model;
        })->firstBy($id));
    }

    public function info()
    {
        $userId = request()->user->id;

        // 重新查询用户并预加载关联数据
        $user = UserModel::with(['roles', 'departments', 'jobs'])->find($userId);

        // 超级管理员返回固定标识，其他用户按自身角色返回
        $roles = $this->user()->isSuperAdmin() ? ['super_admin'] : $user->roles->column('identify');

        $user->setAttr('roles', $roles);
        $user->setAttr('department_ids', $user->departments->column('id'));
        $user->setAttr('department_names', $user->departments->column('department_name'));
        $user->setAttr('job_names', $user->jobs->column('job_name'));
        return $this->success($user);
    }

    public function test()
    {
        // return $this->success($this->user());
        throw new FailedException('登录已过期，请重新登录', CodeEnum::USER_FORBIDDEN->value);
        return $this->error('操作失败');
    }

    public function getMenus()
    {
        return $this->success($this->entity->getAccessibleMenus());
    }

    public function getCodes()
    {
        return $this->success($this->entity->getAccessibleCodes($this->user()));
    }

    /**
     * 重置用户密码
     * @param int $id 用户ID
     * @return \think\Response
     */
    public function resetPassword(int $id)
    {
        return $this->success($this->entity->resetPassword($id));
    }

    /**
     * 获取团队成员列表（Mobile端）
     * @return \think\Response
     */
    public function teamMembers()
    {
        $departmentId = request()->get('department_id');
        $page = request()->get('page', 1);
        $limit = request()->get('limit', 10);

        // 获取当前用户
        $currentUser = $this->user();

        // 如果没有指定部门ID，使用用户的主部门
        if (!$departmentId) {
            $departmentId = $currentUser->main_department_id;
        }

        // 验证用户是否属于该部门
        if (!$currentUser->isSuperAdmin() && !$currentUser->hasDepartment($departmentId)) {
            return $this->error('您不属于该部门，无权查看');
        }

        // 获取部门下的所有用户ID
        $userIds = (new UserDepartment())->getUserIdsBy([$departmentId]);

        // 查询用户列表
        $query = UserModel::whereIn('id', $userIds)
            ->where('status', 1) // 只查询在职用户
            ->with(['jobs', 'departments'])
            ->field(['id', 'fullname', 'avatar', 'mobile', 'email', 'status', 'main_department_id'])
            ->order('id', 'asc');

        // 分页
        $list = $query->page($page, $limit)->select();

        // 格式化数据
        $items = $list->map(function ($user) {
            return [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'avatar' => $user->avatar,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'status' => $user->status,
                'job_names' => $user->jobs->column('job_name'),
                'department_names' => $user->departments->column('department_name'),
            ];
        });

        // 获取总数
        $total = UserModel::whereIn('id', $userIds)->where('status', 1)->count();

        return $this->success([
            'items' => $items,
            'total' => $total,
        ]);
    }
}
