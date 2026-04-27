<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class Dealer implements OptionInterface
{
    public function get()
    {
        return app(\app\common\model\Dealer::class)
            ->field(['dealer_name as label', 'id as value', 'id'])
            ->order('id desc')
            ->select();
    }
}
