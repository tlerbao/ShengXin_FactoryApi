<?php

declare(strict_types=1);

namespace app\admin\event;

/**
 * Cron 任务执行事件类
 * 
 * 当定时任务执行完成后触发此事件，用于记录执行日志
 */
class CronExecuteEvent
{
    /**
     * 任务ID
     *
     * @var int|null
     */
    public ?int $cronId = null;

    /**
     * 执行命令
     *
     * @var string
     */
    public string $command = '';

    /**
     * 开始时间
     *
     * @var int
     */
    public int $startAt = 0;

    /**
     * 结束时间
     *
     * @var int
     */
    public int $endAt = 0;

    /**
     * 执行耗时（秒）
     *
     * @var int
     */
    public int $consuming = 0;

    /**
     * 执行状态
     *
     * @var int
     */
    public int $status = 0;

    /**
     * 执行输出
     *
     * @var string
     */
    public string $output = '';

    /**
     * 错误信息
     *
     * @var string
     */
    public string $errorMessage = '';

    /**
     * 服务器IP
     *
     * @var string
     */
    public string $serverIp = '';

    /**
     * 创建时间戳
     *
     * @var int
     */
    public int $createdAt = 0;

    /**
     * 构造函数
     *
     * @param array $data 执行数据
     */
    public function __construct(array $data)
    {
        // 映射数据字段到属性，确保类型正确
        $this->cronId = $this->ensureInt($data['cron_id'] ?? null);
        $this->command = (string)($data['command'] ?? '');
        $this->startAt = $this->ensureInt($data['start_at'] ?? 0);
        $this->endAt = $this->ensureInt($data['end_at'] ?? 0);
        $this->consuming = $this->ensureInt($data['consuming'] ?? 0);
        $this->status = $this->ensureInt($data['status'] ?? 0);
        $this->output = (string)($data['output'] ?? '');
        $this->errorMessage = (string)($data['error_message'] ?? '');
        $this->serverIp = (string)($data['server_ip'] ?? '');
        $this->createdAt = $this->ensureInt($data['created_at'] ?? 0);
    }

    /**
     * 确保值为整数类型
     *
     * @param mixed $value 输入值
     * @return int|null
     */
    private function ensureInt($value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            $intValue = (int)$value;
            return $intValue > 0 ? $intValue : 0;
        }

        return 0;
    }

    /**
     * 获取执行数据
     *
     * @return array
     */
    public function getData(): array
    {
        return [
            'cron_id' => $this->cronId ?? 0,
            'command' => $this->command,
            'start_at' => $this->startAt,
            'end_at' => $this->endAt,
            'consuming' => $this->consuming,
            'status' => $this->status,
            'output' => $this->output,
            'error_message' => $this->errorMessage,
            'server_ip' => $this->serverIp,
            'created_at' => $this->createdAt,
        ];
    }
}
