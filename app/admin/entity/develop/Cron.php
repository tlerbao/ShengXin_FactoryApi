<?php

namespace app\admin\entity\develop;

use app\admin\event\CronExecuteEvent;
use app\common\support\AndyEntity;
use app\common\enums\CronEnums;
use think\facade\Event;
use Cron\CronExpression;
use Symfony\Component\Process\Process;
use Carbon\Carbon;

class Cron extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isPaginate' => true,
            'autoWriteRelations' => ['creator', 'logs'],
        ];
    }

    /**
     * 手动执行任务
     */
    public function execute($id)
    {
        $cron = $this->firstBy($id);
        if (!$cron) {
            throw new \Exception('定时任务不存在');
        }

        if ($cron['status'] != CronEnums::STATUS_ENABLED) {
            throw new \Exception('定时任务已禁用，无法执行');
        }

        // 检查是否允许重叠执行
        if ($cron['is_overlapping'] == CronEnums::OVERLAP_DENIED) {
            $runningTask = $this->logs()
                ->where('end_at', 'null')
                ->where('status', CronEnums::LOG_STATUS_SUCCESS)
                ->find();

            if ($runningTask) {
                throw new \Exception('任务正在执行中，不允许重叠执行');
            }
        }

        $startTime = time();
        $logData = [
            'cron_id' => $id,
            'command' => $cron['command'],
            'start_at' => $startTime,
            'end_at' => null,
            'consuming' => 0,
            'status' => CronEnums::LOG_STATUS_SUCCESS,
            'output' => '',
            'error_message' => '',
            'server_ip' => $this->getServerIp(),
            'created_at' => $startTime,
        ];

        try {
            $output = $this->runCommand($cron['command'], $cron['timeout'] ?? 300);
            $endTime = time();
            $consuming = $endTime - $startTime;

            // 更新任务统计
            $this->updateTaskStats($id, true, $consuming, $output, null);

            // 计算下次执行时间
            $this->updateNextRunTime($id, $cron['cron_expression'], $cron['timezone']);

            $logData['end_at'] = $endTime;
            $logData['consuming'] = $consuming;
            $logData['output'] = $output;
            $logData['status'] = CronEnums::LOG_STATUS_SUCCESS;

            Event::trigger(new CronExecuteEvent($logData));

            return [
                'success' => true,
                'message' => '任务执行成功',
                'consuming' => $consuming,
                'output' => $output,
            ];
        } catch (\Exception $e) {
            $endTime = time();
            $consuming = $endTime - $startTime;
            $errorMessage = $e->getMessage();

            // 更新任务统计
            $this->updateTaskStats($id, false, $consuming, null, $errorMessage);

            $logData['end_at'] = $endTime;
            $logData['consuming'] = $consuming;
            $logData['status'] = CronEnums::LOG_STATUS_FAILED;
            $logData['error_message'] = $errorMessage;

            Event::trigger(new CronExecuteEvent($logData));

            throw new \Exception('任务执行失败：' . $e->getMessage());
        }
    }

    /**
     * 批量执行任务
     */
    public function executeBatch($ids)
    {
        $results = [];
        foreach ($ids as $id) {
            try {
                $results[$id] = $this->execute($id);
            } catch (\Exception $e) {
                $results[$id] = [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }
        return $results;
    }

    /**
     * 获取需要执行的任务
     */
    public function getScheduledTasks()
    {
        $tasks = $this->where('status', CronEnums::STATUS_ENABLED)
            ->select()
            ->toArray();

        $scheduledTasks = [];
        foreach ($tasks as $task) {
            if ($this->shouldExecute($task['cron_expression'], $task['timezone'])) {
                $scheduledTasks[] = $task;
            }
        }

        return $scheduledTasks;
    }

    /**
     * 检查任务是否需要执行
     */
    public function shouldExecute($cronExpression, $timezone = 'Asia/Shanghai')
    {
        try {
            $cron = new CronExpression($cronExpression);
            $carbon = Carbon::now($timezone);
            return $cron->isDue($carbon->toDateTime());
        } catch (\Exception $e) {
            return false;
        }
    }


    /**
     * 获取下次执行时间
     */
    public function getNextRunTime($cronExpression, $timezone = 'Asia/Shanghai')
    {
        try {
            $cron = new CronExpression($cronExpression);
            $carbon = Carbon::now($timezone);
            $nextRun = $cron->getNextRunDate($carbon->toDateTime());
            return $nextRun->getTimestamp();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 更新下次执行时间
     */
    public function updateNextRunTime($id, $cronExpression, $timezone = 'Asia/Shanghai')
    {
        $nextRunTime = $this->getNextRunTime($cronExpression, $timezone);
        if ($nextRunTime) {
            $this->where('id', $id)->update([
                'next_run_at' => $nextRunTime,
                'last_run_at' => time()
            ]);
        }
    }

    /**
     * 更新任务统计信息
     */
    protected function updateTaskStats($id, $success, $consuming, $output = null, $error = null)
    {
        $updateData = [
            'run_count' => ['inc', 1],
            'last_run_at' => time()
        ];

        if ($success) {
            $updateData['success_count'] = ['inc', 1];
            $updateData['last_output'] = $output;
            $updateData['last_error'] = null;
        } else {
            $updateData['failed_count'] = ['inc', 1];
            $updateData['last_error'] = $error;
        }

        $this->where('id', $id)->update($updateData);
    }


    /**
     * 重置任务统计信息
     */
    public function resetStats($id)
    {
        $cron = $this->firstBy($id);
        if (!$cron) {
            throw new \Exception('定时任务不存在');
        }

        $deletedCount = $this->logs()
            ->where('cron_id', $id)
            ->delete();

        $updateData = [
            'last_run_at' => null,
            'next_run_at' => null,
            'run_count' => 0,
            'success_count' => 0,
            'failed_count' => 0,
            'last_output' => null,
            'last_error' => null,
        ];

        $this->where('id', $id)->update($updateData);

        return [
            'success' => true,
            'message' => '统计信息重置成功',
            'deleted_logs' => $deletedCount,
        ];
    }

    /**
     * 执行命令
     */
    protected function runCommand($command, $timeout = 300)
    {
        if (strpos($command, 'think ') === 0) {
            return $this->runThinkCommand(substr($command, 6), $timeout);
        } else {
            return $this->runShellCommand($command, $timeout);
        }
    }

    /**
     * 执行 ThinkPHP 命令
     */
    protected function runThinkCommand($command, $timeout = 300)
    {
        $projectPath = app_path('../');
        $process = new Process(['php', 'think', $command], $projectPath);
        $process->setTimeout($timeout);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("ThinkPHP 命令执行失败: " . $process->getErrorOutput());
        }

        return $process->getOutput() ?: "ThinkPHP 命令执行完成";
    }

    /**
     * 执行 Shell 命令
     */
    protected function runShellCommand($command, $timeout = 300)
    {
        $process = Process::fromShellCommandline($command);
        $process->setTimeout($timeout);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("命令执行失败: " . $process->getErrorOutput());
        }

        return $process->getOutput() ?: "命令执行完成";
    }

    /**
     * 获取服务器IP
     */
    protected function getServerIp()
    {
        $serverIp = $_SERVER['SERVER_ADDR'] ?? '';
        if (empty($serverIp)) {
            $serverIp = $_SERVER['LOCAL_ADDR'] ?? '';
        }
        if (empty($serverIp)) {
            $serverIp = gethostbyname(gethostname());
        }
        return $serverIp ?: '127.0.0.1';
    }
}
