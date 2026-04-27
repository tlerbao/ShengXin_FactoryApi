<?php

namespace app\common\event;

class LoginLogEvent
{
    /**
     * 用户ID
     * @var int
     */
    public $user_id;

    /**
     * 用户名
     * @var string
     */
    public $username;

    /**
     * 登录IP
     * @var string
     */
    public $login_ip;

    /**
     * 登录时间
     * @var int
     */
    public $login_time;

    /**
     * 浏览器信息
     * @var string
     */
    public $browser;

    /**
     * 操作系统
     * @var string
     */
    public $os;

    /**
     * 登录状态：1成功，2失败
     * @var int
     */
    public $status;

    /**
     * 失败原因
     * @var string
     */
    public $failure_reason;

    /**
     * 登录位置（根据IP解析）
     * @var string
     */
    public $location;

    /**
     * 设备类型
     * @var string
     */
    public $device_type;

    /**
     * 登录门面
     * @var string
     */
    public $guard;

    /**
     * 构造函数
     * 
     * @param array $data 登录数据
     */
    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}
