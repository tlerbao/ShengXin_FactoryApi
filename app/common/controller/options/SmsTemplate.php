<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class SmsTemplate implements OptionInterface
{
    public function get()
    {
        return app(\app\common\model\SmsTemplate::class)
            ->field(['name as label', 'code as value', 'id'])
            ->order('id desc')
            ->select();
    }
}
