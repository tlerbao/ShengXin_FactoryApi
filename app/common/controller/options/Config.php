<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class Config implements OptionInterface
{
    public function get()
    {
        $onlyParent = request()->param('onlyParent', false);
        // MySQL 中 key 为保留字，需使用反引号包裹
        return app(\app\admin\entity\system\Config::class)
            ->field(['`key` as value', 'title as label'])
            ->when($onlyParent, function ($query) {
                $query->where('parent_key', '');
            })
            ->order('sort desc')
            ->select();
    }
}
