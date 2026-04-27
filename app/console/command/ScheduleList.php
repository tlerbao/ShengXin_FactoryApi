<?php

namespace app\console\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\admin\entity\develop\Cron as CronEntity;
use app\common\enums\CronEnums;

/**
 * 查看定时任务列表命令
 * 使用方法：php think schedule:list
 */
class ScheduleList extends Command
{
    protected function configure()
    {
        $this->setName('schedule:list')
            ->setDescription('查看所有定时任务')
            ->setHelp('此命令会显示所有定时任务的详细信息，包括 Cron 表达式和下次执行时间');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('定时任务列表：');
        $output->writeln('');

        try {
            $cronEntity = new CronEntity();
            $crons = $cronEntity->select();

            if (empty($crons)) {
                $output->writeln('没有找到任何定时任务');
                return 0;
            }

            // 表头
            $output->writeln(sprintf(
                '%-5s %-20s %-30s %-15s %-10s %-10s %-20s',
                'ID', '任务名称', '命令', 'Cron表达式', '状态', '重叠', '下次执行'
            ));
            $output->writeln(str_repeat('-', 120));

            foreach ($crons as $cron) {
                $status = $cron['status'] == CronEnums::STATUS_ENABLED ? '启用' : '禁用';
                $overlap = $cron['is_overlapping'] == CronEnums::OVERLAP_ALLOWED ? '允许' : '禁止';

                // 计算下次执行时间
                $nextRunTime = null;
                if ($cron['status'] == CronEnums::STATUS_ENABLED) {
                    if ($cron['next_run_at']) {
                        $nextRunTime = date('Y-m-d H:i:s', $cron['next_run_at']);
                    } else {
                        $nextRun = $cronEntity->getNextRunTime($cron['cron_expression'], $cron['timezone']);
                        $nextRunTime = $nextRun ? date('Y-m-d H:i:s', $nextRun) : '计算失败';
                    }
                } else {
                    $nextRunTime = '已禁用';
                }

                $output->writeln(sprintf(
                    '%-5s %-20s %-30s %-15s %-10s %-10s %-20s',
                    $cron['id'],
                    mb_substr($cron['name'], 0, 18) . (mb_strlen($cron['name']) > 18 ? '..' : ''),
                    mb_substr($cron['command'], 0, 28) . (mb_strlen($cron['command']) > 28 ? '..' : ''),
                    $cron['cron_expression'],
                    $status,
                    $overlap,
                    $nextRunTime
                ));
            }

            $output->writeln('');
            $output->writeln('总计: ' . count($crons) . ' 个任务');
            
            // 显示统计信息
            $cronosArray = $crons->toArray();
            $enabledCount = count(array_filter($cronosArray, fn($cron) => $cron['status'] == CronEnums::STATUS_ENABLED));
            $output->writeln('启用: ' . $enabledCount . ' 个，禁用: ' . (count($cronosArray) - $enabledCount) . ' 个');

            return 0;
        } catch (\Exception $e) {
            $output->writeln('执行出错: ' . $e->getMessage());
            return 1;
        }
    }
}