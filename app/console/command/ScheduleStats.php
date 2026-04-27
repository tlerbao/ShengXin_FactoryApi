<?php

namespace app\console\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\admin\entity\develop\Cron as CronEntity;
use app\common\enums\CronEnums;

/**
 * 查看定时任务统计信息命令
 * 使用方法：php think schedule:stats
 */
class ScheduleStats extends Command
{
    protected function configure()
    {
        $this->setName('schedule:stats')
            ->setDescription('查看定时任务统计信息')
            ->setHelp('此命令会显示定时任务的统计信息，包括任务数量、执行情况等');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('定时任务统计信息：');
        $output->writeln('');

        try {
            $cronEntity = new CronEntity();
            
            // 任务统计
            $totalTasks = $cronEntity->count();
            $enabledTasks = $cronEntity->where('status', CronEnums::STATUS_ENABLED)->count();
            $disabledTasks = $cronEntity->where('status', CronEnums::STATUS_DISABLED)->count();

            $output->writeln('任务统计：');
            $output->writeln('  总任务数: ' . $totalTasks);
            $output->writeln('  启用任务: ' . $enabledTasks);
            $output->writeln('  禁用任务: ' . $disabledTasks);
            $output->writeln('');

            // 今日执行统计
            $today = strtotime(date('Y-m-d'));
            $todaySuccess = $cronEntity->logs()
                ->where('status', CronEnums::LOG_STATUS_SUCCESS)
                ->where('created_at', '>=', $today)
                ->count();
            $todayFailed = $cronEntity->logs()
                ->where('status', CronEnums::LOG_STATUS_FAILED)
                ->where('created_at', '>=', $today)
                ->count();

            $output->writeln('今日执行统计：');
            $output->writeln('  成功次数: ' . $todaySuccess);
            $output->writeln('  失败次数: ' . $todayFailed);
            if ($todaySuccess + $todayFailed > 0) {
                $successRate = round(($todaySuccess / ($todaySuccess + $todayFailed)) * 100, 2);
                $output->writeln('  成功率: ' . $successRate . '%');
            }
            $output->writeln('');

            // 最近执行的任务
            $recentLogs = $cronEntity->logs()
                ->with(['cron'])
                ->order('created_at DESC')
                ->limit(10)
                ->select();

            if (!empty($recentLogs)) {
                $output->writeln('最近执行的任务：');
                $output->writeln(sprintf('%-20s %-30s %-10s %-8s', '执行时间', '任务名称', '状态', '耗时(秒)'));
                $output->writeln(str_repeat('-', 70));
                
                foreach ($recentLogs as $log) {
                    $status = $log['status'] == CronEnums::LOG_STATUS_SUCCESS ? '成功' : '失败';
                    $taskName = $log['cron']['name'] ?? '未知任务';
                    $time = date('Y-m-d H:i:s', (int)$log['created_at']);

                    $output->writeln(sprintf(
                        '%-20s %-30s %-10s %-8s',
                        $time,
                        mb_substr($taskName, 0, 28) . (mb_strlen($taskName) > 28 ? '..' : ''),
                        $status,
                        $log['consuming']
                    ));
                }
                $output->writeln('');
            }

            // 任务执行情况汇总
            $taskStats = $cronEntity->field('id, name, run_count, success_count, failed_count, last_run_at')
                ->where('run_count', '>', 0)
                ->order('run_count DESC')
                ->limit(5)
                ->select();

            if (!empty($taskStats)) {
                $output->writeln('执行最多的任务（Top 5）：');
                $output->writeln(sprintf('%-30s %-8s %-8s %-8s %-20s', '任务名称', '总次数', '成功', '失败', '最后执行'));
                $output->writeln(str_repeat('-', 80));
                
                foreach ($taskStats as $task) {
                    $lastRun = $task['last_run_at'] ? date('Y-m-d H:i:s', (int)$task['last_run_at']) : '从未执行';
                    
                    $output->writeln(sprintf(
                        '%-30s %-8s %-8s %-8s %-20s',
                        mb_substr($task['name'], 0, 28) . (mb_strlen($task['name']) > 28 ? '..' : ''),
                        $task['run_count'],
                        $task['success_count'],
                        $task['failed_count'],
                        $lastRun
                    ));
                }
            }

            return 0;
        } catch (\Exception $e) {
            $output->writeln('执行出错: ' . $e->getMessage());
            return 1;
        }
    }
}