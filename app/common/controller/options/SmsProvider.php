<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class SmsProvider implements OptionInterface
{
    public function get()
    {
        return app(\app\common\model\SmsProvider::class)
            ->field(['name as label', 'id as value', 'id'])
            ->order('sort desc')
            ->select();
    }
}
