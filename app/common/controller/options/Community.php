<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class Community implements OptionInterface
{
    public function get()
    {
        $region = request()->param('region');

        return app(\app\common\model\Community::class)
            ->field(['name as label', 'id as value', 'id'])
            ->when($region, function ($query) use ($region) {
                $query->where('region', $region);
            })
            ->order('id desc')
            ->select();
    }
}
