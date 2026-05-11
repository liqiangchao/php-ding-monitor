<?php

namespace PhpDingMonitor\Core;

use PhpDingMonitor\Channels\ChannelInterface;
use PhpDingMonitor\Channels\RobotChannel;
use PhpDingMonitor\Channels\WorkNoticeChannel;
use PhpDingMonitor\Exceptions\ConfigurationException;
use Psr\Log\LoggerInterface;

/**
 * 核心异常处理器
 * 负责判断是否发送通知、格式化消息、调用通道发送
 */
class ExceptionHandler
{
    private array $config;
    private RateLimiter $rateLimiter;
    private ?LoggerInterface $logger;
    private ?ChannelInterface $channel = null;
    private string $environment = 'production';

    /**
     * 构造函数
     *
     * @param array $config 配置数组
     * @param LoggerInterface|null $logger PSR日志接口实例
     */
    public function __construct(array $config, ?LoggerInterface $logger = null)
    {
        $this->config = $config;
        $this->rateLimiter = new RateLimiter($config['rate_limit'] ?? []);
        $this->logger = $logger;
    }

    /**
     * 设置当前运行环境
     *
     * @param string $env 环境名称，如 production、local
     * @return void
     */
    public function setEnvironment(string $env): void
    {
        $this->environment = $env;
    }

    /**
     * 设置自定义通知通道（用于测试或扩展）
     *
     * @param ChannelInterface $channel 通道实例
     * @return void
     */
    public function setChannel(ChannelInterface $channel): void
    {
        $this->channel = $channel;
    }

    /**
     * 处理异常：判断是否通知、格式化、发送
     *
     * @param \Throwable $e 异常对象
     * @param mixed $request 请求对象或数组，可为null
     * @return void
     */
    public function handle(\Throwable $e, $request = null): void
    {
        // 1. 检查是否启用
        if (!$this->isEnabled()) {
            return;
        }

        // 2. 检查是否在忽略列表中
        if ($this->shouldIgnore($e)) {
            return;
        }

        // 3. 提取请求数据
        $requestData = $this->extractRequestData($request);
        $route = $requestData['url'] ?? '';

        // 4. 频率限制检查
        if (!$this->rateLimiter->attempt(get_class($e), $route)) {
            return;
        }

        // 5. 格式化消息
        $message = MessageFormatter::format($e, $requestData, $this->environment);

        // 6. 发送通知
        try {
            $channel = $this->resolveChannel();
            $channel->send($message['title'], $message['content']);
        } catch (\Throwable $channelException) {
            // 通知发送失败不影响主流程
            if ($this->logger) {
                $this->logger->error('钉钉异常通知发送失败：' . $channelException->getMessage());
            }
        }

        // 7. 可选写入日志
        if ($this->config['log_enabled'] ?? true) {
            $this->writeLog($e, $requestData);
        }
    }

    /**
     * 检查当前是否启用异常通知
     *
     * @return bool
     */
    private function isEnabled(): bool
    {
        $enabled = $this->config['enabled'] ?? true;
        if (!$enabled) {
            return false;
        }

        $environments = $this->config['environments'] ?? ['production'];
        return in_array($this->environment, $environments, true);
    }

    /**
     * 判断异常是否应该被忽略
     *
     * @param \Throwable $e 异常对象
     * @return bool true=忽略，false=不忽略
     */
    private function shouldIgnore(\Throwable $e): bool
    {
        // 检查异常类是否在忽略列表中
        $ignoreExceptions = $this->config['ignore_exceptions'] ?? [];
        foreach ($ignoreExceptions as $ignoreClass) {
            if ($e instanceof $ignoreClass) {
                return true;
            }
        }

        // 检查HTTP状态码是否在忽略列表中（异常实现HttpExceptionInterface时）
        $ignoreHttpCodes = $this->config['ignore_http_codes'] ?? [404];
        if (method_exists($e, 'getStatusCode')) {
            $statusCode = $e->getStatusCode();
            if (in_array($statusCode, $ignoreHttpCodes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 根据配置解析通知通道实例
     *
     * @return ChannelInterface
     * @throws ConfigurationException 配置错误时抛出
     */
    private function resolveChannel(): ChannelInterface
    {
        // 如果已手动设置通道，优先使用
        if ($this->channel !== null) {
            return $this->channel;
        }

        $channelName = $this->config['channel'] ?? 'robot';

        if ($channelName === 'work_notice') {
            return new WorkNoticeChannel($this->config['work_notice'] ?? []);
        }

        if ($channelName === 'robot') {
            return new RobotChannel($this->config['robot'] ?? []);
        }

        throw new ConfigurationException("不支持的通知通道：{$channelName}");
    }

    /**
     * 从请求对象中提取请求数据
     * 兼容：null、PSR-7 ServerRequestInterface、Laravel Request、关联数组
     *
     * @param mixed $request 请求对象或数组
     * @return array 统一格式的请求数据
     */
    private function extractRequestData($request): array
    {
        // null 时返回空数组
        if ($request === null) {
            return [];
        }

        // TaskContext 定时任务/命令上下文
        if ($request instanceof TaskContext) {
            return $request->toArray();
        }

        // 已经是数组
        if (is_array($request)) {
            return [
                'method' => $request['method'] ?? 'CLI',
                'url' => $request['url'] ?? 'N/A',
                'params' => $request['params'] ?? $request,
                'headers' => $request['headers'] ?? [],
            ];
        }

        // PSR-7 ServerRequestInterface
        if (interface_exists('Psr\Http\Message\ServerRequestInterface') && $request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return [
                'method' => $request->getMethod(),
                'url' => (string) $request->getUri(),
                'params' => $request->getQueryParams() + $request->getParsedBody(),
                'headers' => $request->getHeaders(),
            ];
        }

        // Laravel Request（通过方法存在性判断）
        if (method_exists($request, 'getMethod') && method_exists($request, 'fullUrl')) {
            $params = [];
            if (method_exists($request, 'all')) {
                $params = $request->all();
            }
            $headers = [];
            if (method_exists($request, 'headers')) {
                $headersObj = $request->headers;
                if (is_object($headersObj) && method_exists($headersObj, 'all')) {
                    $headers = $headersObj->all();
                }
            }

            return [
                'method' => $request->getMethod(),
                'url' => $request->fullUrl(),
                'params' => $params,
                'headers' => $headers,
            ];
        }

        // 无法识别的类型，返回空数组
        return [];
    }

    /**
     * 将异常信息写入日志
     *
     * @param \Throwable $e 异常对象
     * @param array $requestData 请求数据
     * @return void
     */
    private function writeLog(\Throwable $e, array $requestData): void
    {
        if ($this->logger === null) {
            return;
        }

        $context = [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'request' => $requestData,
        ];

        $this->logger->error('接口异常：' . $e->getMessage(), $context);
    }
}
