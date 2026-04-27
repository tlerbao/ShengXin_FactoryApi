<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\admin\entity\permission\Department as DepartmentEntity;
use think\Request;
use think\Response;

/**
 * @property DepartmentEntity $entity
 */
class Department extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new DepartmentEntity();
    }

    public function index()
    {
        return $this->success($this->entity->setBeforeGetList(function ($query) {
            return $query->order('sort', 'asc')->order('id', 'asc')->with(['users'])->withCount('users');
        })->getList());
    }

    /**
     * 获取组织架构树（用于组织架构选择器）
     * @return \think\Response
     */
    public function orgTree()
    {
        $includeUsers = $this->request->param('include_users', true);

        // 将字符串转为布尔值
        if (is_string($includeUsers)) {
            $includeUsers = filter_var($includeUsers, FILTER_VALIDATE_BOOLEAN);
        }

        $tree = $this->entity->getOrgTree($includeUsers);

        return $this->success($tree);
    }

    /**
     * 批量排序
     *
     * @time 2023/12/01 15:00
     * @param Request $request
     * @return Response
     */
    public function sort(Request $request): Response
    {
        $sortData = $request->post('sortData');

        if (empty($sortData) || !is_array($sortData)) {
            return $this->error('参数错误');
        }

        $result = $this->entity->batchUpdateSort($sortData);

        return $result ?
            $this->success('排序更新成功') :
            $this->error('排序更新失败');
    }
}
