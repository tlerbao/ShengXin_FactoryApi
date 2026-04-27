<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class ConfigGroup implements OptionInterface
{
    public function get()
    {
        return app(\app\admin\entity\system\DictData::class)
            ->field('label,value')
            ->where('code', 'system_config_group')
            ->select()
            ->toArray();
    }
}
