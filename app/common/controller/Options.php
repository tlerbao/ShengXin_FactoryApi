<?php

namespace app\common\controller;

use app\common\controller\options\Factory;
use app\common\support\controller\Response;

class Options
{
    use Response;

    public function get($option)
    {
        return $this->success(Factory::make($option)->get());
    }
}
