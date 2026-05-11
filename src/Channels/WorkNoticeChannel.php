<?php

namespace PhpDingMonitor\Channels;

use GuzzleHttp\Client;

/**
 * 钉钉工作通知通道
 */
class WorkNoticeChannel implements ChannelInterface
{
    private string $corpId;
    private string $appKey;
    private string $appSecret;
    private string $agentId;
    private array $userIdList;
    private Client $httpClient;

    public function __construct(array $config)
    {
        $this->corpId = $config['corp_id'] ?? '';
        $this->appKey = $config['app_key'] ?? '';
        $this->appSecret = $config['app_secret'] ?? '';
        $this->agentId = $config['agent_id'] ?? '';
        $this->userIdList = $config['userid_list'] ?? [];
        $this->httpClient = new Client([
            'connect_timeout' => 5,
            'timeout' => 10,
        ]);
    }

    /**
     * 发送工作通知
     */
    public function send(string $title, string $content): bool
    {
        try {
            $accessToken = $this->getAccessToken();
            if (empty($accessToken)) {
                return false;
            }

            $url = 'https://oapi.dingtalk.com/topapi/message/corpconversation/asyncsend_v2?access_token=' . $accessToken;

            $response = $this->httpClient->post($url, [
                'json' => [
                    'agent_id' => $this->agentId,
                    'userid_list' => implode(',', $this->userIdList),
                    'msg' => [
                        'msgtype' => 'markdown',
                        'markdown' => [
                            'title' => $title,
                            'text' => $content,
                        ],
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
     * 获取 access_token，支持本地缓存
     */
    private function getAccessToken(): string
    {
        $cacheFile = sys_get_temp_dir() . '/ding_access_token_' . md5($this->appKey) . '.json';

        // 先尝试从缓存读取
        if (file_exists($cacheFile)) {
            $cache = json_decode(file_get_contents($cacheFile), true);
            if (isset($cache['access_token'], $cache['expires_at']) && $cache['expires_at'] > time()) {
                return $cache['access_token'];
            }
        }

        // 缓存不存在或已过期，重新请求
        try {
            $url = 'https://oapi.dingtalk.com/gettoken?appkey=' . $this->appKey . '&appsecret=' . $this->appSecret;
            $response = $this->httpClient->get($url);
            $body = json_decode((string) $response->getBody(), true);

            if (!isset($body['access_token'])) {
                return '';
            }

            $accessToken = $body['access_token'];
            $expiresIn = $body['expires_in'] ?? 7200;

            // 写入缓存，提前 60 秒过期
            file_put_contents($cacheFile, json_encode([
                'access_token' => $accessToken,
                'expires_at' => time() + $expiresIn - 60,
            ]));

            return $accessToken;
        } catch (\Throwable $e) {
            return '';
        }
    }
}
