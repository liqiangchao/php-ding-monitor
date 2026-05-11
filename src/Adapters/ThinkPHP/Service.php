<?php

namespace PhpDingMonitor\Adapters\ThinkPHP;

use think\Service as BaseService;
use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\ExceptionHandler;

/**
 * ThinkPHP 服务类
 * 自动注册并初始化钉钉异常通知，监听全局异常事件
 */
class Service extends BaseService
{
    /**
     * 注册服务
     * 加载配置并初始化 SDK 异常处理器
     *
     * @return void
     */
    public function register(): void
    {
        // 加载应用配置，若不存在则使用默认配置
        $configFile = $this->app->getConfigPath() . 'php_ding_monitor.php';
        if (file_exists($configFile)) {
            $config = include $configFile;
        } else {
            $config = include __DIR__ . '/../../../config/php-ding-monitor.php';
        }

        // 初始化 SDK
        PhpDingMonitor::init($config);

        /** @var ExceptionHandler $handler */
        $handler = PhpDingMonitor::getInstance();
        $handler->setEnvironment($this->app->env('app_env', 'production'));

        // 注册安装命令
        $this->commands([
            \PhpDingMonitor\Adapters\ThinkPHP\Commands\InstallCommand::class
        ]);
    }

    /**
     * 启动服务
     * 注册全局异常监听事件
     *
     * @return void
     */
    public function boot(): void
    {
        // 注册HTTP异常监听事件
        $this->app->event->listen('AppException', function ($event) {
            PhpDingMonitor::capture($event['exception'], $event['request'] ?? null);
        });

        // 注册命令/定时任务异常监听事件
        $this->app->event->listen('CommandException', [CommandListener::class, 'handle']);

        // 在控制台模式下设置全局异常处理
        if ($this->app->runningInConsole()) {
            $this->registerConsoleExceptionHandler();
        }
    }

    /**
     * 注册控制台全局异常处理
     *
     * @return void
     */
    private function registerConsoleExceptionHandler(): void
    {
        set_exception_handler(function (\Throwable $e) {
            try {
                $commandName = $_SERVER['argv'][1] ?? 'think:console';
                $arguments = array_slice($_SERVER['argv'] ?? [], 2);
                PhpDingMonitor::captureTask($e, $commandName, 'command', $arguments);
            } catch (\Throwable $notifyException) {
                // 静默
            }
            throw $e;
        });
    }
}
