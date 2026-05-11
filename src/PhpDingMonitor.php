<?php

namespace PhpDingMonitor;

use PhpDingMonitor\Core\ExceptionHandler;

/**
 * SDK主入口静态类
 * 提供静态方法快速初始化、捕获异常
 */
class PhpDingMonitor
{
    private static ?ExceptionHandler $instance = null;

    /**
     * 初始化异常处理器（无框架模式下手动调用）
     *
     * @param array $config 完整配置数组
     * @return void
     */
    public static function init(array $config): void
    {
        self::$instance = new ExceptionHandler($config);
    }

    /**
     * 捕获异常并发送通知
     *
     * @param \Throwable $e 异常对象
     * @param mixed $request 请求对象，可为null
     * @return void
     */
    public static function capture(\Throwable $e, $request = null): void
    {
        self::getInstance()->handle($e, $request);
    }

    /**
     * 捕获定时任务/命令异常并发送通知
     *
     * @param \Throwable $e 异常对象
     * @param string $taskName 任务/命令名称
     * @param string $taskType 任务类型: schedule/command/queue/custom
     * @param array $arguments 任务参数
     * @return void
     */
    public static function captureTask(\Throwable $e, string $taskName, string $taskType = 'command', array $arguments = []): void
    {
        $context = new \PhpDingMonitor\Core\TaskContext($taskName, $taskType, $arguments);
        self::getInstance()->handle($e, $context);
    }

    /**
     * 捕获定时计划任务异常
     *
     * @param \Throwable $e 异常对象
     * @param string $taskName 任务名称
     * @param array $arguments 任务参数
     * @return void
     */
    public static function captureSchedule(\Throwable $e, string $taskName, array $arguments = []): void
    {
        self::captureTask($e, $taskName, 'schedule', $arguments);
    }

    /**
     * 捕获队列任务异常
     *
     * @param \Throwable $e 异常对象
     * @param string $jobName 队列任务名称
     * @param array $payload 任务负载数据
     * @return void
     */
    public static function captureQueue(\Throwable $e, string $jobName, array $payload = []): void
    {
        self::captureTask($e, $jobName, 'queue', $payload);
    }

    /**
     * 获取处理器实例
     * 若未初始化则抛出异常提示
     *
     * @return ExceptionHandler
     * @throws \RuntimeException 未初始化时抛出
     */
    public static function getInstance(): ExceptionHandler
    {
        if (self::$instance === null) {
            throw new \RuntimeException('PhpDingMonitor 尚未初始化，请先调用 PhpDingMonitor::init($config)');
        }

        return self::$instance;
    }

    /**
     * 设置已有实例（供框架适配器使用）
     *
     * @param ExceptionHandler $handler 处理器实例
     * @return void
     */
    public static function setInstance(ExceptionHandler $handler): void
    {
        self::$instance = $handler;
    }
}
