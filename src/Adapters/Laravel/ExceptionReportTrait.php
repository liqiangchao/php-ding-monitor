<?php

namespace PhpDingMonitor\Adapters\Laravel;

use PhpDingMonitor\PhpDingMonitor;

/**
 * Laravel 异常报告 Trait
 * 在应用异常处理器的 report() 方法中使用此 Trait 来集成钉钉通知
 */
trait ExceptionReportTrait
{
    /**
     * 将异常上报到钉钉
     * 建议在 report() 方法中调用此方法
     *
     * @param \Throwable $e 异常对象
     * @return void
     */
    public function reportToDing(\Throwable $e): void
    {
        PhpDingMonitor::capture($e, request());
    }
}
