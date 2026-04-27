<?php

namespace app\console\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use app\admin\entity\develop\Cron as CronEntity;

/**
 * 手动执行指定定时任务命令
 * 使用方法：php think schedule:execute 任务ID
 */
class ScheduleExecute extends Command
{
    protected function configure()
    {
        $this->setName('schedule:execute')
            ->addArgument('id', Argument::REQUIRED, '要执行的任务ID')
            ->setDescription('手动执行指定的定时任务')
            ->setHelp('此命令会立即执行指定的定时任务，例如：php think schedule:execute 1');
    }

    protected function execute(Input $input, Output $output)
    {
        $taskId = $input->getArgument('id');

        $output->writeln('[' . date('Y-m-d H:i:s') . '] 开始执行任务 ID: ' . $taskId);

        try {
            $cronEntity = new CronEntity();
            $result = $cronEntity->execute($taskId);

            $output->writeln('[' . date('Y-m-d H:i:s') . '] 任务执行成功！');
            $output->writeln('执行结果: ' . $result['message']);
            $output->writeln('执行耗时: ' . $result['consuming'] . ' 秒');

            if (!empty($result['output'])) {
                $output->writeln('执行输出:');
                $output->writeln($result['output']);
            }

            return 0;
        } catch (\Exception $e) {
            $output->writeln('[' . date('Y-m-d H:i:s') . '] 任务执行失败: ' . $e->getMessage());
            return 1;
        }
    }
}
