<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;
use app\admin\entity\permission\User as UserEntity;

class Store implements OptionInterface
{
    public function get()
    {
        // 获取参数：是否只查询当前用户所属门店
        $currentUserOnly = request()->get('currentUserOnly', false);

        // 如果只查询当前用户所属门店
        if ($currentUserOnly) {
            $userEntity = new UserEntity();
            $stores = $userEntity->getUserStores();

            // 转换为 options 格式
            return $stores->map(function ($store) {
                return [
                    'label' => $store->department_name,
                    'value' => $store->id,
                    'id' => $store->id,
                ];
            })->toArray();
        }

        // 查询所有门店
        return app(\app\common\model\Department::class)
            ->field(['department_name as label', 'id as value', 'id'])
            ->order('sort asc')
            ->where('is_store', 2)
            ->select();
    }
}
