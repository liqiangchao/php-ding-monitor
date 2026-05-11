<?php

namespace PhpDingMonitor\Adapters\ThinkPHP;

use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\TaskContext;

/**
 * ThinkPHP 命令/定时任务异常监听器
 * 用于在控制台命令和定时任务中捕获异常
 */
class CommandListener
{
    /**
     * 监听命令执行异常事件
     * 可在 ThinkPHP 事件配置中注册: 'CommandException' => [CommandListener::class]
     *
     * @param array $event 事件数据 ['command' => string, 'exception' => \Throwable, 'arguments' => array]
     * @return void
     */
    public function handle(array $event): void
    {
        try {
            $commandName = $event['command'] ?? 'unknown:command';
            $exception = $event['exception'] ?? null;
            $arguments = $event['arguments'] ?? [];
            $taskType = $event['task_type'] ?? 'command';

            if ($exception === null || !$exception instanceof \Throwable) {
                return;
            }

            $context = new TaskContext($commandName, $taskType, $arguments);
            PhpDingMonitor::getInstance()->handle($exception, $context);
        } catch (\Throwable $e) {
            // 通知失败不影响主流程
        }
    }

    /**
     * 快捷方法：在命令代码中手动调用
     * 用于在 try-catch 中手动上报定时任务异常
     *
     * 用法:
     * try { ... } catch (\Throwable $e) {
     *     CommandListener::report($e, 'cron:sync-data', ['--force' => true]);
     *     throw $e;
     * }
     *
     * @param \Throwable $e 异常
     * @param string $commandName 命令名称
     * @param array $arguments 命令参数
     * @param string $taskType 任务类型
     * @return void
     */
    public static function report(\Throwable $e, string $commandName, array $arguments = [], string $taskType = 'schedule'): void
    {
        try {
            PhpDingMonitor::captureTask($e, $commandName, $taskType, $arguments);
        } catch (\Throwable $notifyException) {
            // 静默失败
        }
    }
}
