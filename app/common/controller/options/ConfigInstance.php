<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class ConfigInstance implements OptionInterface
{
    public function get()
    {
        return app(\app\admin\entity\system\Config::class)
            ->field('instance as value, instance as label')
            ->where('instance', '<>', '')
            ->whereNotNull('instance')
            ->group('instance')
            ->select()
            ->toArray();
    }
}
