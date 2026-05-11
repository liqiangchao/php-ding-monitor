<?php

return [
    // 是否启用异常通知
    'enabled' => env('DING_MONITOR_ENABLED', true),

    // 生效环境列表
    'environments' => ['production'],

    // 通知通道: work_notice 或 robot
    'channel' => env('DING_MONITOR_CHANNEL', 'robot'),

    // 忽略的异常类列表
    'ignore_exceptions' => [],

    // 忽略的HTTP状态码
    'ignore_http_codes' => [404],

    // 频率限制
    'rate_limit' => [
        'enabled' => true,
        'ttl_minutes' => 5,
        'max_attempts' => 3,
    ],

    // 是否同时写入框架日志
    'log_enabled' => true,
    'log_channel' => null,

    // 钉钉工作通知配置
    'work_notice' => [
        'corp_id' => env('DING_CORP_ID', ''),
        'app_key' => env('DING_APP_KEY', ''),
        'app_secret' => env('DING_APP_SECRET', ''),
        'agent_id' => env('DING_AGENT_ID', ''),
        'userid_list' => [],
    ],

    // 钉钉群机器人配置
    'robot' => [
        'webhook' => env('DING_ROBOT_WEBHOOK', ''),
        'secret' => env('DING_ROBOT_SECRET', ''),
        'at_mobiles' => [],
        'at_all' => false,
    ],
];
