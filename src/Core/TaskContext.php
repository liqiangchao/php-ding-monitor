<?php

namespace PhpDingMonitor\Core;

/**
 * 定时任务/控制台命令上下文信息类
 * 用于非HTTP场景下的异常信息收集
 */
class TaskContext
{
    private string $taskName;       // 任务/命令名称
    private string $taskType;       // 类型: schedule/command/queue/custom
    private array $arguments;       // 命令参数
    private ?string $startTime;     // 任务开始时间
    private array $extra;           // 额外上下文信息

    public function __construct(
        string $taskName,
        string $taskType = 'command',
        array $arguments = [],
        ?string $startTime = null,
        array $extra = []
    ) {
        $this->taskName = $taskName;
        $this->taskType = $taskType;
        $this->arguments = $arguments;
        $this->startTime = $startTime ?: date('Y-m-d H:i:s');
        $this->extra = $extra;
    }

    public function getTaskName(): string { return $this->taskName; }
    public function getTaskType(): string { return $this->taskType; }
    public function getArguments(): array { return $this->arguments; }
    public function getStartTime(): ?string { return $this->startTime; }
    public function getExtra(): array { return $this->extra; }

    /**
     * 转换为数组格式（兼容现有extractRequestData处理逻辑）
     */
    public function toArray(): array
    {
        return [
            'method' => strtoupper($this->taskType),
            'url' => $this->taskName,
            'params' => $this->arguments,
            'headers' => [],
            'is_task' => true,
            'task_type' => $this->taskType,
            'task_name' => $this->taskName,
            'start_time' => $this->startTime,
            'extra' => $this->extra,
        ];
    }

    // 快捷静态工厂方法
    public static function schedule(string $taskName, array $arguments = []): self
    {
        return new self($taskName, 'schedule', $arguments);
    }

    public static function command(string $commandName, array $arguments = []): self
    {
        return new self($commandName, 'command', $arguments);
    }

    public static function queue(string $jobName, array $payload = []): self
    {
        return new self($jobName, 'queue', $payload);
    }
}
