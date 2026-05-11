<?php

namespace PhpDingMonitor\Adapters\Yii2;

use yii\base\BootstrapInterface;
use yii\base\Application;
use yii\console\Application as ConsoleApplication;
use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\ExceptionHandler;
use PhpDingMonitor\Core\TaskContext;

/**
 * Yii2 控制台应用引导组件
 * 用于捕获控制台命令和定时任务中的异常
 */
class ConsoleBootstrap implements BootstrapInterface
{
    /**
     * 引导控制台应用
     *
     * @param Application $app
     * @return void
     */
    public function bootstrap($app)
    {
        // 仅在控制台应用中生效
        if (!$app instanceof ConsoleApplication) {
            return;
        }

        // 从 Yii 参数加载配置
        $config = $app->params['phpDingMonitor'] ?? [];
        if (empty($config)) {
            return;
        }

        // 初始化 SDK（如果还未初始化）
        try {
            PhpDingMonitor::getInstance();
        } catch (\RuntimeException $e) {
            PhpDingMonitor::init($config);
            PhpDingMonitor::getInstance()->setEnvironment(YII_ENV);
        }

        // 注册全局异常处理
        set_exception_handler(function (\Throwable $e) use ($app) {
            try {
                // 尝试获取当前正在执行的命令信息
                $route = '';
                $params = [];
                
                if ($app->controller !== null) {
                    $route = $app->controller->id . '/' . ($app->controller->action ? $app->controller->action->id : 'index');
                }
                if ($app->requestedRoute) {
                    $route = $app->requestedRoute;
                }
                $params = $app->requestedParams ?? [];

                $context = TaskContext::command($route ?: 'yii:console', $params);
                PhpDingMonitor::getInstance()->handle($e, $context);
            } catch (\Throwable $notifyException) {
                // 通知失败不影响原异常
            }
            
            // 继续抛出给Yii原始错误处理
            throw $e;
        });
    }
}
