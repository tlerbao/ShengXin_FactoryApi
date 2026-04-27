<?php

namespace app\admin\validate;

use think\Validate;

class LoginValidate extends Validate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'username|用户名' => 'require',
        'password|密码' => 'require',
    ];

    /**
     * 错误信息
     *
     * @var array
     */
    protected $message = [
        'username.require' => '用户名不能为空',
        'password.require' => '密码不能为空',
    ];

    /**
     * 验证场景
     *
     * @var array
     */
    protected $scene = [
        'login' => ['mobile', 'password'],
    ];
}
