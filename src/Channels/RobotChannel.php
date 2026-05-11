<?php

namespace PhpDingMonitor\Channels;

use GuzzleHttp\Client;

/**
 * 钉钉群机器人通道
 */
class RobotChannel implements ChannelInterface
{
    private string $webhook;
    private string $secret;
    private array $atMobiles;
    private bool $atAll;
    private Client $httpClient;

    public function __construct(array $config)
    {
        $this->webhook = $config['webhook'] ?? '';
        $this->secret = $config['secret'] ?? '';
        $this->atMobiles = $config['at_mobiles'] ?? [];
        $this->atAll = $config['at_all'] ?? false;
        $this->httpClient = new Client([
            'connect_timeout' => 5,
            'timeout' => 10,
        ]);
    }

    /**
     * 发送群机器人消息
     */
    public function send(string $title, string $content): bool
    {
        try {
            $webhookUrl = $this->buildWebhookUrl();

            // 在 markdown text 末尾追加 @手机号 文本
            $text = $content;
            if (!empty($this->atMobiles)) {
                $mentions = array_map(function ($mobile) {
                    return '@' . $mobile;
                }, $this->atMobiles);
                $text .= "\n\n" . implode(' ', $mentions);
            }

            $response = $this->httpClient->post($webhookUrl, [
                'json' => [
                    'msgtype' => 'markdown',
                    'markdown' => [
                        'title' => $title,
                        'text' => $text,
                    ],
                    'at' => [
                        'atMobiles' => $this->atMobiles,
                        'isAtAll' => $this->atAll,
                    ],
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);

            return isset($body['errcode']) && $body['errcode'] === 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 构建带签名的 webhook URL
     */
    private function buildWebhookUrl(): string
    {
        $url = $this->webhook;

        if (empty($this->secret)) {
            return $url;
        }

        $timestamp = round(microtime(true) * 1000);
        $stringToSign = $timestamp . "\n" . $this->secret;
        $sign = base64_encode(hash_hmac('sha256', $stringToSign, $this->secret, true));
        $sign = urlencode($sign);

        $separator = strpos($url, '?') === false ? '?' : '&';
        $url .= $separator . 'timestamp=' . $timestamp . '&sign=' . $sign;

        return $url;
    }
}
