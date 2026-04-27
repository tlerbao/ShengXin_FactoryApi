<?php

namespace app;

use app\common\model\User as UserModel;
// 应用请求对象类
class Request extends \think\Request
{
    /**
     * @var UserModel|null
     */
    public $user = null;
}
