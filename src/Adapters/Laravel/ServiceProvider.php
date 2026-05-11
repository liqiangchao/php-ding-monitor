<?php

namespace PhpDingMonitor\Adapters\Laravel;

use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use PhpDingMonitor\Core\ExceptionHandler;
use PhpDingMonitor\PhpDingMonitor;
use Psr\Log\LoggerInterface;

/**
 * Laravel 服务提供者
 * 负责在 Laravel 框架中注册异常处理器、发布配置
 */
class ServiceProvider extends BaseServiceProvider
{
    /**
     * 注册服务
     * 合并配置并注册 ExceptionHandler 单例
     *
     * @return void
     */
    public function register(): void
    {
        // 合并默认配置到应用配置
        $this->mergeConfigFrom(
            __DIR__ . '/../../../config/php-ding-monitor.php',
            'php-ding-monitor'
        );

        // 注册 ExceptionHandler 为单例
        $this->app->singleton(ExceptionHandler::class, function ($app) {
            $config = $app['config']->get('php-ding-monitor');
            $logger = $app->make(LoggerInterface::class);

            $handler = new ExceptionHandler($config, $logger);
            $handler->setEnvironment($app->environment());

            // 将实例设置到静态入口，供全局使用
            PhpDingMonitor::setInstance($handler);

            return $handler;
        });
    }

    /**
     * 启动服务
     * 发布配置文件到应用配置目录
     *
     * @return void
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../../config/php-ding-monitor.php' => config_path('php-ding-monitor.php'),
        ], 'php-ding-monitor');

        // 注册 Artisan 命令
        if ($this->app->runningInConsole()) {
            $this->commands([
                \PhpDingMonitor\Adapters\Laravel\Commands\InstallCommand::class
            ]);
        }

        // 注册定时任务和队列异常事件监听
        if ($this->app->runningInConsole()) {
            $events = $this->app->make(\Illuminate\Contracts\Events\Dispatcher::class);

            // 定时任务失败事件
            if (class_exists(\Illuminate\Console\Events\ScheduledTaskFailed::class)) {
                $events->subscribe(\PhpDingMonitor\Adapters\Laravel\ScheduleEventSubscriber::class);
            }

            // 队列任务失败事件
            if (class_exists(\Illuminate\Queue\Events\JobFailed::class)) {
                $events->listen(\Illuminate\Queue\Events\JobFailed::class, [\PhpDingMonitor\Adapters\Laravel\QueueExceptionHandler::class, 'handle']);
            }
        }
    }
}
