<?php

namespace PhpDingMonitor\Adapters\Laravel;

use Closure;
use Illuminate\Http\Request;
use PhpDingMonitor\PhpDingMonitor;

/**
 * Laravel 全局异常捕获中间件
 * 自动捕获请求处理过程中的异常并发送钉钉通知
 */
class Middleware
{
    /**
     * 处理传入请求
     * 捕获异常后发送通知，然后继续抛出异常不影响框架正常处理
     *
     * @param Request $request 请求对象
     * @param Closure $next 下一个中间件
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            return $next($request);
        } catch (\Throwable $e) {
            PhpDingMonitor::capture($e, $request);
            throw $e; // 继续抛出，不影响框架正常异常处理
        }
    }
}
