<?php

namespace PhpDingMonitor\Channels;

/**
 * 通知通道接口
 */
interface ChannelInterface
{
    /**
     * 发送通知
     *
     * @param string $title 消息标题
     * @param string $content Markdown格式内容
     * @return bool 是否发送成功
     */
    public function send(string $title, string $content): bool;
}
