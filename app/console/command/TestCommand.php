<?php

namespace app\console\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;

class TestCommand extends Command
{
    protected function configure()
    {
        $this->setName('app:test')
            ->setDescription('测试命令 - 用于验证定时任务执行')
            ->addArgument('param', Argument::OPTIONAL, '可选参数', 'default');
    }

    protected function execute(Input $input, Output $output)
    {
        $param = $input->getArgument('param');
        $timestamp = date('Y-m-d H:i:s');
        $message = "[{$timestamp}] 测试命令执行成功！参数: {$param}";

        $output->writeln($message);

        // 记录到日志文件
        $logFile = runtime_path() . 'logs/test_command.log';
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, $message . PHP_EOL, FILE_APPEND | LOCK_EX);

        return 0;
    }
}
