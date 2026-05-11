<?php

namespace PhpDingMonitor\Core;

/**
 * 基于文件缓存的简单频率限制器
 */
class RateLimiter
{
    private bool $enabled;
    private int $ttlMinutes;
    private int $maxAttempts;
    private string $cacheDir;

    /**
     * @param array $config 频率限制配置
     */
    public function __construct(array $config)
    {
        $this->enabled = $config['enabled'] ?? true;
        $this->ttlMinutes = $config['ttl_minutes'] ?? 5;
        $this->maxAttempts = $config['max_attempts'] ?? 3;
        $this->cacheDir = sys_get_temp_dir() . '/php-ding-monitor';

        // 确保缓存目录存在
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * 判断是否允许发送通知
     *
     * @param string $exceptionClass 异常类名
     * @param string $route 请求路由
     * @return bool true=允许发送，false=超过频率限制
     */
    public function attempt(string $exceptionClass, string $route): bool
    {
        if (!$this->enabled) {
            return true;
        }

        $key = $this->getCacheKey($exceptionClass, $route);
        $file = $this->cacheDir . '/' . $key . '.json';
        $ttl = $this->ttlMinutes * 60;

        $records = $this->cleanup($file, $ttl);

        if (count($records) >= $this->maxAttempts) {
            return false;
        }

        $records[] = time();
        @file_put_contents($file, json_encode($records), LOCK_EX);

        return true;
    }

    /**
     * 生成缓存键
     *
     * @param string $class 异常类名
     * @param string $route 请求路由
     * @return string
     */
    private function getCacheKey(string $class, string $route): string
    {
        return md5($class . '|' . $route);
    }

    /**
     * 清理过期记录并返回有效记录
     *
     * @param string $file 缓存文件路径
     * @param int $ttl 有效时间（秒）
     * @return array 有效的时间戳记录
     */
    private function cleanup(string $file, int $ttl): array
    {
        if (!file_exists($file)) {
            return [];
        }

        $content = @file_get_contents($file);
        $records = json_decode($content, true) ?: [];
        $now = time();

        $valid = [];
        foreach ($records as $timestamp) {
            if (($now - $timestamp) <= $ttl) {
                $valid[] = $timestamp;
            }
        }

        return $valid;
    }
}
