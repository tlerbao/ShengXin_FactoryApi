<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;

class User implements OptionInterface
{
    public function get()
    {

        return app(\app\common\model\User::class)
            ->field(['fullname as label', 'id as value', 'id'])
            ->order('id desc')
            ->select();
    }
}
