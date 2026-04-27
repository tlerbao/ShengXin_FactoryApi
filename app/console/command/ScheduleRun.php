<?php

namespace app\console\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\admin\entity\develop\Cron as CronEntity;
use app\common\enums\CronEnums;

/**
 * 定时任务调度命令
 * 使用方法：php think schedule:run
 */
class ScheduleRun extends Command
{
    protected function configure()
    {
        $this->setName('schedule:run')
            ->setDescription('运行定时任务调度器')
            ->setHelp('此命令会检查并执行所有到期的定时任务');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('[' . date('Y-m-d H:i:s') . '] 开始执行定时任务调度器...');

        try {
            $cronEntity = new CronEntity();
            
            // 先更新所有任务的下次执行时间
            $this->updateAllNextRunTimes($cronEntity, $output);
            
            // 获取需要执行的任务
            $scheduledTasks = $cronEntity->getScheduledTasks();

            if (empty($scheduledTasks)) {
                $output->writeln('[' . date('Y-m-d H:i:s') . '] 没有需要执行的任务');
                return 0;
            }

            $output->writeln('[' . date('Y-m-d H:i:s') . '] 找到 ' . count($scheduledTasks) . ' 个待执行任务');

            $successCount = 0;
            $failedCount = 0;

            foreach ($scheduledTasks as $task) {
                $output->writeln('[' . date('Y-m-d H:i:s') . '] 执行任务: ' . $task['name'] . ' (' . $task['command'] . ')');

                try {
                    $result = $cronEntity->execute($task['id']);
                    $output->writeln('[' . date('Y-m-d H:i:s') . '] 任务执行成功: ' . $task['name'] . ', 耗时: ' . $result['consuming'] . '秒');
                    
                    if (!empty($result['output'])) {
                        $output->writeln('输出: ' . substr($result['output'], 0, 200) . (strlen($result['output']) > 200 ? '...' : ''));
                    }
                    
                    $successCount++;
                } catch (\Exception $e) {
                    $output->writeln('[' . date('Y-m-d H:i:s') . '] 任务执行失败: ' . $task['name'] . ', 错误: ' . $e->getMessage());
                    $failedCount++;
                }

                // 避免任务执行过于频繁
                sleep(1);
            }

            $output->writeln('[' . date('Y-m-d H:i:s') . '] 任务执行完成，成功: ' . $successCount . ', 失败: ' . $failedCount);

            return 0;
        } catch (\Exception $e) {
            $output->writeln('[' . date('Y-m-d H:i:s') . '] 执行出错: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * 更新所有任务的下次执行时间
     */
    private function updateAllNextRunTimes(CronEntity $cronEntity, Output $output)
    {
        $tasks = $cronEntity->where('status', CronEnums::STATUS_ENABLED)->select();
        $updated = 0;
        
        foreach ($tasks as $task) {
            $nextRunTime = $cronEntity->getNextRunTime($task['cron_expression'], $task['timezone']);
            if ($nextRunTime && (!$task['next_run_at'] || $task['next_run_at'] <= time())) {
                $cronEntity->where('id', $task['id'])->update(['next_run_at' => $nextRunTime]);
                $updated++;
            }
        }
        
        if ($updated > 0) {
            $output->writeln('[' . date('Y-m-d H:i:s') . '] 更新了 ' . $updated . ' 个任务的执行时间');
        }
    }
}
