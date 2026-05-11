<?php

namespace PhpDingMonitor\Adapters\Yii2;

use yii\web\ErrorHandler as BaseErrorHandler;
use PhpDingMonitor\PhpDingMonitor;

/**
 * Yii2 错误处理器扩展
 * 继承自 Yii2 的 ErrorHandler，在异常处理前先发送钉钉通知
 */
class ErrorHandler extends BaseErrorHandler
{
    /**
     * 处理异常
     * 先发送钉钉通知，再调用父类处理
     *
     * @param \Throwable $exception 异常对象
     * @return void
     */
    public function handleException($exception)
    {
        // 先发送钉钉通知
        try {
            PhpDingMonitor::capture($exception, \Yii::$app->getRequest());
        } catch (\Throwable $e) {
            // 通知发送失败不影响正常错误处理
        }

        // 调用父类处理
        parent::handleException($exception);
    }
}
