<?php

namespace PhpDingMonitor\Adapters\Laravel;

use Illuminate\Queue\Events\JobFailed;
use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\TaskContext;

/**
 * Laravel 队列任务失败监听器
 * 监听 JobFailed 事件并发送钉钉通知
 */
class QueueExceptionHandler
{
    /**
     * 处理队列任务失败事件
     *
     * @param JobFailed $event
     * @return void
     */
    public function handle(JobFailed $event): void
    {
        try {
            $jobName = $event->job->resolveName();
            $payload = $event->job->payload();

            $context = TaskContext::queue($jobName, [
                'connection' => $event->connectionName ?? '',
                'queue' => $event->job->getQueue() ?? '',
                'attempts' => $event->job->attempts() ?? 0,
                'payload_size' => strlen(json_encode($payload)),
            ]);

            PhpDingMonitor::getInstance()->handle($event->exception, $context);
        } catch (\Throwable $e) {
            // 通知失败不影响主流程
        }
    }
}
