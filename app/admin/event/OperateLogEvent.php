<?php

declare(strict_types=1);

namespace app\admin\event;

/**
 * 后台操作日志事件
 */
class OperateLogEvent
{
    /**
     * 模块名称
     * @var string
     */
    public string $module;

    /**
     * 操作类型
     * @var string
     */
    public string $operate;

    /**
     * 路由
     * @var string
     */
    public string $route;

    /**
     * 参数
     * @var array|string
     */
    public $params;

    /**
     * IP地址
     * @var string
     */
    public string $ip;

    /**
     * 创建人ID
     * @var int
     */
    public int $creatorId;

    /**
     * 请求方法
     * @var string
     */
    public string $method;

    /**
     * 操作说明
     * @var string
     */
    public string $description = '';

    /**
     * 操作结果（成功/失败）
     * @var bool
     */
    public bool $success = true;

    /**
     * 错误信息
     * @var string
     */
    public string $errorMessage = '';

    /**
     * HTTP状态码
     * @var int
     */
    public int $httpCode = 200;

    /**
     * 请求开始时间（时间戳）
     * @var int
     */
    public int $startAt = 0;

    /**
     * 请求处理耗时（毫秒）
     * @var int
     */
    public int $timeTaken = 0;

    /**
     * 构造函数
     */
    public function __construct(array $data)
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}
