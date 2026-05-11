<?php

namespace PhpDingMonitor\Adapters\Yii2;

use yii\base\BootstrapInterface;
use yii\base\Application;
use PhpDingMonitor\PhpDingMonitor;
use PhpDingMonitor\Core\ExceptionHandler;

/**
 * Yii2 引导组件
 * 通过应用事件集成钉钉异常通知
 */
class Bootstrap implements BootstrapInterface
{
    /**
     * 引导应用
     * 从 Yii 参数加载配置并初始化 SDK，注册异常处理事件
     *
     * @param Application $app 应用实例
     * @return void
     */
    public function bootstrap($app)
    {
        // 从 Yii 参数或组件配置加载 SDK 配置
        $config = $app->params['phpDingMonitor'] ?? [];
        if (empty($config)) {
            return;
        }

        // 初始化 SDK
        PhpDingMonitor::init($config);

        /** @var ExceptionHandler $handler */
        $handler = PhpDingMonitor::getInstance();
        $handler->setEnvironment(YII_ENV);

        // 在请求开始前设置 PHP 异常处理器
        $app->on(Application::EVENT_BEFORE_REQUEST, function () use ($app) {
            set_exception_handler(function (\Throwable $e) use ($app) {
                PhpDingMonitor::capture($e, $app->getRequest());
                // 恢复 Yii 的错误处理，继续抛出异常
                throw $e;
            });
        });
    }
}
