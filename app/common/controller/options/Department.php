<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;
use app\common\support\AndyModelCollection;


class Department implements OptionInterface
{
    public function get()
    {
        $asTrue = request()->get('asTrue', false);

        $query = app(\app\common\model\Department::class)
            ->field(['department_name as label', 'id as value', 'id', 'parent_id'])
            ->order('sort desc')
            ->select();

        if ($asTrue) {
            /** @var AndyModelCollection $query */
            $query = $query->toTree();
        }

        return $query;
    }
}
