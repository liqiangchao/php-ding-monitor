<?php

namespace PhpDingMonitor\Adapters\Laravel;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\CommandFinished;
use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\TaskContext;

/**
 * Laravel 定时任务和命令异常事件订阅者
 * 监听 ScheduledTaskFailed 和 CommandFinished 事件
 */
class ScheduleEventSubscriber
{
    /**
     * 处理定时任务执行失败事件（Laravel 9+）
     *
     * @param ScheduledTaskFailed $event
     * @return void
     */
    public function handleScheduledTaskFailed(ScheduledTaskFailed $event): void
    {
        try {
            $task = $event->task;
            $taskName = $task->command ?? $task->description ?? 'Unknown Schedule';
            
            $context = TaskContext::schedule($taskName, [
                'expression' => $task->expression ?? '',
                'description' => $task->description ?? '',
                'timezone' => $task->timezone ?? '',
            ]);

            PhpDingMonitor::getInstance()->handle($event->exception, $context);
        } catch (\Throwable $e) {
            // 通知失败不影响主流程
        }
    }

    /**
     * 注册事件监听
     *
     * @param \Illuminate\Events\Dispatcher $events
     * @return array
     */
    public function subscribe($events): array
    {
        return [
            ScheduledTaskFailed::class => 'handleScheduledTaskFailed',
        ];
    }
}
