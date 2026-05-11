# PhpDingMonitor - PHP 接口异常监控 SDK

## 📌 简介

**PhpDingMonitor** 是一款专为 PHP 项目设计的轻量级异常监控 SDK，当线上 HTTP 接口、定时任务、控制台命令或队列任务发生未处理的异常时，它能**自动将异常信息推送到钉钉**，让开发和运维团队第一时间感知并定位问题，无需人工盯着日志排查。

想象一下：凌晨 2 点，你的线上接口突然报错，如果没有监控，可能要等到用户投诉才发现。而接入本 SDK 后，异常发生**秒级**即推送到钉钉群，异常类型、错误信息、请求参数、堆栈摘要一目了然，帮你把故障响应时间从「小时级」缩短到「分钟级」。

---

## ✨ 功能特性

- 🔴 **自动捕获未处理异常** — 通过中间件或异常处理器自动捕获，零侵入业务代码
- 📨 **双通道通知** — 支持钉钉「群机器人」和「工作通知」两种通道，按需选择
- ⏰ **非 HTTP 场景全覆盖** — 支持定时任务（Schedule）、控制台命令（Command）、队列任务（Queue）异常通知
- 🛡️ **内置频率限制** — 基于异常类型和请求路由自动限流，5 分钟内同一异常最多发 3 条，防止告警轰炸
- 🏗️ **多框架开箱即用** — 提供 Laravel 9+、ThinkPHP 6/8、Yii2 的官方适配器，一键安装
- 📝 **无框架模式** — 纯 PHP 项目直接调用静态 API 即可集成
- 🔍 **请求数据自动提取** — 自动识别并提取请求方式、URL、参数、请求头
- 🚫 **可配置忽略规则** — 支持按异常类和 HTTP 状态码配置白名单，404 等常见异常自动过滤
- 📦 **PSR-4 自动加载** — Composer 一键安装，完全遵循 PSR-4 规范
- 🔒 **发送失败不影响主流程** — 所有通知发送均在 try-catch 中，失败只写日志，接口正常响应

---

## 📁 目录结构

```
src/
├── Adapters/
│   ├── Laravel/
│   │   ├── Commands/
│   │   │   └── InstallCommand.php       # Laravel 一键安装命令
│   │   ├── ExceptionReportTrait.php     # Laravel 异常报告 Trait
│   │   ├── Middleware.php               # Laravel 全局异常捕获中间件
│   │   ├── QueueExceptionHandler.php    # Laravel 队列任务失败监听器
│   │   ├── ScheduleEventSubscriber.php  # Laravel 定时任务失败事件订阅者
│   │   └── ServiceProvider.php          # Laravel 服务提供者
│   ├── ThinkPHP/
│   │   ├── Commands/
│   │   │   └── InstallCommand.php       # ThinkPHP 一键安装命令
│   │   ├── CommandListener.php          # ThinkPHP 命令/定时任务异常监听器
│   │   ├── Middleware.php               # ThinkPHP 全局异常捕获中间件
│   │   └── Service.php                  # ThinkPHP 服务类
│   └── Yii2/
│       ├── Commands/
│       │   └── InstallController.php    # Yii2 安装命令
│       ├── Bootstrap.php                # Yii2 Web 应用引导组件
│       ├── ConsoleBootstrap.php         # Yii2 控制台应用引导组件
│       └── ErrorHandler.php             # Yii2 错误处理器扩展
├── Channels/
│   ├── ChannelInterface.php             # 通知通道接口
│   ├── RobotChannel.php                 # 钉钉群机器人通道
│   └── WorkNoticeChannel.php            # 钉钉工作通知通道
├── Core/
│   ├── ExceptionHandler.php             # 核心异常处理器
│   ├── MessageFormatter.php             # Markdown 消息格式化器
│   ├── RateLimiter.php                  # 基于文件缓存的频率限制器
│   └── TaskContext.php                  # 定时任务/命令上下文信息类
├── Exceptions/
│   ├── ConfigurationException.php       # 配置异常
│   └── NotifierException.php            # 通知异常
└── PhpDingMonitor.php                   # SDK 静态入口类
```

---

## 🚀 安装

### 环境要求

| 依赖 | 版本要求 | 说明 |
|------|---------|------|
| PHP | >= 7.4 | 核心运行环境 |
| Composer | 任意 | 依赖管理工具 |
| GuzzleHTTP | ^7.0 | HTTP 请求客户端 |
| psr/log | ^1.0\|^2.0\|^3.0 | PSR 日志接口 |

### Composer 安装

```bash
composer require gupo/php-ding-monitor
```

安装完成后，根据你使用的框架，继续阅读下方对应的集成教程。

---

## 🔧 钉钉配置前置准备

### 方式一：创建钉钉群机器人（推荐，最简单）

> 适合：快速接入，不需要企业应用权限，任何钉钉群都能用。

**详细步骤：**

1. **打开钉钉群** → 点击右上角「群设置」（齿轮图标）
2. 选择「智能群助手」→ 点击「添加机器人」
3. 选择「自定义」机器人（通过 Webhook 接入自定义服务）
4. **安全设置**：选择「加签」，系统会生成一个 **Secret**（以 `SEC` 开头），务必复制保存
5. 点击「完成」，复制 **Webhook 地址**（格式如：`https://oapi.dingtalk.com/robot/send?access_token=xxx`）
6. 将 Webhook 地址和 Secret 填入项目配置即可

> ⚠️ **重要**：加签 Secret 是必填项，否则机器人消息发送会失败。请妥善保管，不要泄露到公开代码仓库。

### 方式二：创建钉钉企业内部应用（工作通知）

> 适合：需要向指定员工发送私聊工作通知，而非群消息。

**详细步骤：**

1. 登录 [钉钉开放平台](https://open.dingtalk.com) → 使用企业管理员账号
2. 进入「应用开发」→「企业内部开发」→「创建应用」
3. 填写应用名称（如「异常监控」）、应用描述，选择应用类型为「微应用」
4. 创建完成后，在应用详情页获取以下信息：
   - **AppKey**
   - **AppSecret**
   - **AgentId**
5. 进入「权限管理」，申请以下权限：
   - `qyapi_get_token`（获取 AccessToken）
   - `dingtalk.oapi.message.corpconversation.asyncsend_v2`（发送工作通知）
6. 获取 **CorpId**：点击右上角企业名称 →「企业管理」→ 复制「CorpId」
7. 获取接收人的 **userid**：在「通讯录」中找到对应成员，复制其「userid」
8. 将以上信息填入项目配置即可

---

## 📖 各框架集成教程

---

### Laravel 9+ 完整集成教程

#### 第一步：安装包

在项目根目录下执行：

```bash
composer require gupo/php-ding-monitor
```

#### 第二步：一键安装

```bash
php artisan ding-monitor:install
```

执行后，安装命令会自动完成以下操作：

- ✅ 发布配置文件到 `config/php-ding-monitor.php`
- ✅ 将异常捕获中间件 `
PhpDingMonitor
tAdapters
Laravel
Middleware::class` 注册到 `app/Http/Kernel.php` 的全局中间件数组中
- ✅ 在控制台输出后续配置指引

> 💡 如果配置文件已存在，可添加 `--force` 参数强制覆盖：`php artisan ding-monitor:install --force`

#### 第三步：配置 `.env`

打开项目根目录的 `.env` 文件，添加以下环境变量：

```dotenv
# ==============================================
# 钉钉异常通知配置
# ==============================================

# 是否启用异常通知
ding_MONITOR_ENABLED=true

# 通知通道选择：robot（群机器人）或 work_notice（工作通知）
ding_MONITOR_CHANNEL=robot

# --- 群机器人配置（channel=robot 时生效） ---
ding_ROBOT_WEBHOOK=https://oapi.dingtalk.com/robot/send?access_token=你的token
ding_ROBOT_SECRET=SEC你的密钥

# --- 工作通知配置（channel=work_notice 时生效，取消注释即可） ---
# ding_MONITOR_CHANNEL=work_notice
# ding_CORP_ID=你的企业ID
# ding_APP_KEY=你的AppKey
# ding_APP_SECRET=你的AppSecret
# ding_AGENT_ID=你的AgentId
```

> 🔴 **注意**：如果你的 `.env` 文件中有前缀为 `ding_` 的其他配置变量，请注意区分。本 SDK 的环境变量前缀是 `ding_MONITOR_`。

#### 第四步：配置接收人

编辑 `config/php-ding-monitor.php`，找到对应通道的接收人配置：

```php
<?php

return [
    // ... 其他配置保持不变 ...

    // 钉钉群机器人配置（channel 为 robot 时生效）
    'robot' => [
        'webhook'    => env('ding_ROBOT_WEBHOOK', ''),
        'secret'     => env('ding_ROBOT_SECRET', ''),
        'at_mobiles' => ['13800138000', '13900139000'],  // @指定手机号列表
        'at_all'     => false,                            // 是否 @所有人
    ],

    // 钉钉工作通知配置（channel 为 work_notice 时生效）
    'work_notice' => [
        'corp_id'     => env('ding_CORP_ID', ''),
        'app_key'     => env('ding_APP_KEY', ''),
        'app_secret'  => env('ding_APP_SECRET', ''),
        'agent_id'    => env('ding_AGENT_ID', ''),
        'userid_list' => ['user001', 'user002'],  // 接收通知的用户 ID 列表
    ],
];
```

> 💡 `at_mobiles` 中的手机号必须是钉钉群成员已绑定的手机号，才能正确 @ 到人。

#### 第五步：配置忽略规则（可选）

如果你希望某些异常不发送通知（如 404 路由不存在、表单验证失败等），编辑配置文件：

```php
<?php

return [
    // ... 其他配置 ...

    // 忽略的异常类列表（完全限定类名）
    'ignore_exceptions' => [
        \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,  // 404 路由不存在
        \Illuminate\Validation\ValidationException::class,                     // 表单验证失败
        \Illuminate\Auth\AuthenticationException::class,                       // 未登录
    ],

    // 忽略的 HTTP 状态码（异常需实现 getStatusCode() 方法）
    'ignore_http_codes' => [404, 422, 401],
];
```

#### 第六步：验证是否生效

创建一个测试路由，在 `routes/web.php` 中添加：

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/test-ding-notify', function () {
    throw new \RuntimeException('测试钉钉异常通知 - 如果收到这条消息，说明配置成功！');
});
```

然后访问 `http://你的域名/test-ding-notify`，应该会看到 Laravel 的异常页面，同时钉钉群/工作通知收到一条告警消息。

#### 方式 B：通过异常处理器集成（替代中间件方式）

如果你不想使用中间件方式，可以通过 Laravel 的异常处理器集成：

```php
<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use PhpDingMonitor\Adapters\Laravel\ExceptionReportTrait;
use Throwable;

class Handler extends ExceptionHandler
{
    use ExceptionReportTrait;

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            $this->reportToDing($e);
        });
    }
}
```

> 💡 **中间件方式 vs Trait 方式**：
> - **中间件方式**：可以获取到完整的请求对象，消息中包含请求参数和 URL，推荐用于 Web 接口监控。
> - **Trait 方式**：更轻量，直接在异常报告阶段触发，推荐用于已成熟项目的平滑接入。

#### 定时任务和队列异常（自动生效）

Laravel 的 `ServiceProvider` 已自动注册以下事件监听，**无需任何额外配置**：

- `Illuminate\Console\Events\ScheduledTaskFailed` — 定时任务失败自动通知
- `Illuminate\Queue\Events\JobFailed` — 队列任务失败自动通知

如果你需要在 Artisan 命令中手动上报异常：

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpDingMonitor\PhpDingMonitor;

class SyncDataCommand extends Command
{
    protected $signature = 'sync:data {--force}';
    protected $description = '同步数据';

    public function handle()
    {
        try {
            // 业务逻辑...
            $this->syncData();
        } catch (\Throwable $e) {
            // 手动上报到钉钉
            PhpDingMonitor::captureTask
                $e,
                $this->getName(),           // 命令名称：sync:data
                'command',                  // 任务类型
                $this->arguments()          // 命令参数
            );
            throw $e; // 继续抛出，让框架处理
        }
    }
}
```

---

### ThinkPHP 6/8 完整集成教程

#### 第一步：安装包

```bash
composer require gupo/php-ding-monitor
```

#### 第二步：一键安装

```bash
php think ding-monitor:install
```

执行后，安装命令会自动完成以下操作：

- ✅ 发布配置文件到 `config/php_ding_monitor.php`
- ✅ 将中间件注册到 `app/middleware.php`
- ✅ 将服务类注册到 `app/service.php`

> 💡 如果配置文件已存在，可添加 `--force` 参数强制覆盖：`php think ding-monitor:install --force`

#### 第三步：编辑配置文件

打开 `config/php_ding_monitor.php`：

```php
<?php

return [
    // 是否启用异常通知
    'enabled' => true,

    // 生效环境列表，只有在以下环境才会发送通知
    'environments' => ['production'],

    // 通知通道：work_notice（工作通知）或 robot（群机器人）
    'channel' => 'robot',

    // 忽略的异常类列表
    'ignore_exceptions' => [
        \think\exception\RouteNotFoundException::class,
        \think\exception\ValidateException::class,
    ],

    // 忽略的 HTTP 状态码
    'ignore_http_codes' => [404, 422],

    // 频率限制配置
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
        'corp_id'     => '',
        'app_key'     => '',
        'app_secret'  => '',
        'agent_id'    => '',
        'userid_list' => [],
    ],

    // 钉钉群机器人配置
    'robot' => [
        'webhook'    => 'https://oapi.dingtalk.com/robot/send?access_token=你的token',
        'secret'     => 'SEC你的密钥',
        'at_mobiles' => ['13800138000'],
        'at_all'     => false,
    ],
];
```

#### 第四步：验证

在控制器中创建一个测试方法：

```php
<?php

namespace app\controller;

use think\Controller;

class Test extends Controller
{
    public function testNotify()
    {
        throw new \RuntimeException('测试钉钉异常通知 - 如果收到这条消息，说明配置成功！');
    }
}
```

配置对应路由后访问，应收到钉钉告警消息。

#### 定时任务中手动上报

ThinkPHP 的 `Service` 已自动注册控制台异常处理。如果需要在定时任务代码中手动上报：

```php
<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use PhpDingMonitor\Adapters\ThinkPHP\CommandListener;

class SyncData extends Command
{
    protected function configure()
    {
        $this->setName('cron:sync-data')
             ->addOption('force', 'f', null, '强制同步');
    }

    protected function execute(Input $input, Output $output)
    {
        try {
            // 业务逻辑...
        } catch (\Throwable $e) {
            // 手动上报到钉钉
            CommandListener::report(
                $e,
                'cron:sync-data',
                ['--force' => $input->getOption('force')],
                'schedule'  // 任务类型：schedule / command / queue
            );
            throw $e;
        }
    }
}
```

也可以通过事件方式触发：

```php
<?php

// 在命令或定时任务中触发事件
 event('CommandException', [
     'command'   => 'sync:orders',
     'exception' => $e,
     'arguments' => ['--date' => '2024-01-01'],
     'task_type' => 'schedule',
 ]);
```

---

### Yii2 完整集成教程

#### 第一步：安装包

```bash
composer require gupo/php-ding-monitor
```

#### 第二步：运行安装命令

Yii2 需要先注册安装命令，再执行安装。

编辑 `config/console.php`，在 `controllerMap` 中注册命令：

```php
<?php

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'controllerMap' => [
        // ... 其他命令 ...
        'ding-monitor' => \PhpDingMonitor\Adapters\Yii2\Commands\InstallController::class
    ],
    // ...
];
```

然后执行安装命令：

```bash
php yii ding-monitor/install
```

执行后，安装命令会发布配置文件到 `config/php-ding-monitor.php`，并在控制台输出完整的注册步骤指引。

#### 第三步：配置 `params.php`

编辑 `config/params.php`：

```php
<?php

return [
    // ... 其他参数 ...

    'phpDingMonitor' => [
        // 是否启用
        'enabled' => true,

        // 生效环境
        'environments' => ['production'],

        // 通知通道
        'channel' => 'robot',

        // 频率限制
        'rate_limit' => [
            'enabled' => true,
            'ttl_minutes' => 5,
            'max_attempts' => 3,
        ],

        // 忽略的异常类
        'ignore_exceptions' => [],

        // 忽略的 HTTP 状态码
        'ignore_http_codes' => [404],

        // 日志配置
        'log_enabled' => true,
        'log_channel' => null,

        // 群机器人配置
        'robot' => [
            'webhook'    => 'https://oapi.dingtalk.com/robot/send?access_token=xxx',
            'secret'     => 'SECxxx',
            'at_mobiles' => ['13800138000'],
            'at_all'     => false,
        ],

        // 工作通知配置
        'work_notice' => [
            'corp_id'     => '',
            'app_key'     => '',
            'app_secret'  => '',
            'agent_id'    => '',
            'userid_list' => [],
        ],
    ],
];
```

#### 第四步：注册 Bootstrap

**Web 应用**：编辑 `config/web.php`

```php
<?php

return [
    'id' => 'app',
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        // ... 其他引导组件 ...
        \PhpDingMonitor\Adapters\Yii2\Bootstrap::class
    ],
    // ...
];
```

**控制台应用（定时任务/命令）**：编辑 `config/console.php`

```php
<?php

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        // ... 其他引导组件 ...
        \PhpDingMonitor\Adapters\Yii2\ConsoleBootstrap::class
    ],
    // ...
];
```

#### 第五步：（可选）替换 ErrorHandler

如果你想在 Yii2 的错误处理流程中也接入钉钉通知，可以替换默认的错误处理器：

```php
<?php

// config/web.php
return [
    'components' => [
        // ... 其他组件 ...
        'errorHandler' => [
            'class' => \PhpDingMonitor\Adapters\Yii2\ErrorHandler::class,
        ],
    ],
];
```

> 💡 **Bootstrap vs ErrorHandler**：
> - **Bootstrap**：通过 `set_exception_handler` 捕获未处理异常，轻量且不影响 Yii2 原有错误处理流程，推荐。
> - **ErrorHandler**：替换 Yii2 原生错误处理器，在异常处理前发送通知，适合需要深度集成的场景。

---

### 无框架/纯 PHP 模式

如果你的项目没有使用任何框架，或者使用的是未列出的框架，可以直接使用 SDK 的静态 API：

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use PhpDingMonitor\PhpDingMonitor;

// ========== 初始化配置 ==========
PhpDingMonitor::init([
    // 是否启用
    'enabled' => true,

    // 生效环境
    'environments' => ['production'],

    // 通知通道
    'channel' => 'robot',

    // 频率限制
    'rate_limit' => [
        'enabled' => true,
        'ttl_minutes' => 5,
        'max_attempts' => 3,
    ],

    // 忽略的异常
    'ignore_exceptions' => [],
    'ignore_http_codes' => [404],

    // 日志配置
    'log_enabled' => true,
    'log_channel' => null,

    // 群机器人配置
    'robot' => [
        'webhook'    => 'https://oapi.dingtalk.com/robot/send?access_token=你的token',
        'secret'     => 'SEC你的密钥',
        'at_mobiles' => ['13800138000'],
        'at_all'     => false,
    ],

    // 工作通知配置（如使用 work_notice 通道）
    'work_notice' => [
        'corp_id'     => '',
        'app_key'     => '',
        'app_secret'  => '',
        'agent_id'    => '',
        'userid_list' => [],
    ],
]);

// ========== 方式 1: 全局异常处理 ==========
set_exception_handler(function (\Throwable $e) {
    PhpDingMonitor::captureQueue
    // 继续你的原有异常处理...
    http_response_code(500);
    echo '服务器内部错误';
});

// ========== 方式 2: try-catch 中手动上报 ==========
try {
    // 业务逻辑
    $result = riskyOperation();
} catch (\Throwable $e) {
    PhpDingMonitor::captureQueue
    // 继续处理异常...
    throw $e;
}

// ========== 方式 3: 定时任务上报 ==========
try {
    // 定时任务逻辑
    runDailySync();
} catch (\Throwable $e) {
    PhpDingMonitor::captureTask($e, 'cron:daily-sync', 'schedule');
    throw $e;
}

// ========== 方式 4: 队列任务上报 ==========
try {
    // 队列任务逻辑
    processOrder($orderId);
} catch (\Throwable $e) {
    PhpDingMonitor::captureQueue($e, 'App\Jobs\ProcessOrder', ['order_id' => $orderId]);
    throw $e;
}
```

---

## ⚙️ 完整配置项说明

| 配置项 | 类型 | 默认值 | 说明 |
|--------|------|--------|------|
| `enabled` | bool | `true` | 是否启用异常通知 |
| `environments` | array | `['production']` | 生效环境列表，只有当前环境在此列表中才会发送通知 |
| `channel` | string | `'robot'` | 通知通道，可选：`robot`（群机器人）、`work_notice`（工作通知） |
| `ignore_exceptions` | array | `[]` | 忽略的异常类列表，填入完全限定类名，这些异常不会触发通知 |
| `ignore_http_codes` | array | `[404]` | 忽略的 HTTP 状态码，异常需实现 `getStatusCode()` 方法 |
| `rate_limit.enabled` | bool | `true` | 是否启用频率限制 |
| `rate_limit.ttl_minutes` | int | `5` | 频率限制时间窗口（分钟） |
| `rate_limit.max_attempts` | int | `3` | 时间窗口内同一异常最多发送次数 |
| `log_enabled` | bool | `true` | 是否同时将异常信息写入框架日志 |
| `log_channel` | string\|null | `null` | 日志通道标识 |
| `work_notice.corp_id` | string | `''` | 钉钉企业 ID（CorpId） |
| `work_notice.app_key` | string | `''` | 钉钉应用 AppKey |
| `work_notice.app_secret` | string | `''` | 钉钉应用 AppSecret |
| `work_notice.agent_id` | string | `''` | 钉钉应用 AgentId |
| `work_notice.userid_list` | array | `[]` | 接收工作通知的用户 ID 列表 |
| `robot.webhook` | string | `''` | 群机器人 Webhook 地址 |
| `robot.secret` | string | `''` | 群机器人加签密钥（以 SEC 开头） |
| `robot.at_mobiles` | array | `[]` | 需要 @ 的手机号列表 |
| `robot.at_all` | bool | `false` | 是否 @ 所有人 |

---

## 📨 通知消息示例

### HTTP 接口异常通知格式

钉钉收到的 Markdown 消息如下：

```markdown
## ⚠️ 接口异常告警

---

**异常类名:** `RuntimeException`

**异常代码:** `0`

**错误信息:** 测试异常

**文件位置:** `/app/Http/Controllers/TestController.php:25`

---

**请求方式:** `POST`

**请求URL:** https://api.example.com/users/create

**请求参数摘要:**
```json
{"name":"test","email":"test@example.com"}
```

---

**堆栈摘要:**
```
#0 /app/Http/Controllers/TestController.php(25): ...
#1 /vendor/laravel/framework/src/...
```

---

**发生时间:** 2024-01-15 14:30:25

**运行环境/框架:** production
```

### 定时任务异常通知格式

```markdown
## ⚠️ 定时任务异常告警

---

**异常类名:** `PDOException`

**异常代码:** `0`

**错误信息:** SQLSTATE[HY000] Connection refused

**文件位置:** `/app/Console/Commands/SyncData.php:45`

---

**任务类型:** `定时任务`

**任务名称:** `cron:sync-data`

**任务参数:**
```json
{"--force":true}
```

**任务开始时间:** 2024-01-15 02:00:00

---

**堆栈摘要:**
```
#0 /app/Console/Commands/SyncData.php(45): ...
```

---

**异常发生时间:** 2024-01-15 02:00:35

**运行环境/框架:** production
```

---

## 🔄 频率限制说明

SDK 内置了基于文件缓存的频率限制器，防止异常风暴导致钉钉消息轰炸：

- **限流维度**：同一异常类名 + 同一请求路由（或任务名称）组合
- **默认策略**：5 分钟内同一组合最多发送 3 次通知
- **缓存机制**：基于文件缓存，缓存在系统临时目录（`sys_get_temp_dir() . '/php-ding-monitor'`）下，无需 Redis、Memcached 等外部依赖
- **可配置**：支持通过 `rate_limit.enabled` 完全禁用，或自定义 `ttl_minutes` 和 `max_attempts`

> 💡 当频率限制被触发时，SDK 不会发送通知，但异常仍会被记录到框架日志中（如果 `log_enabled` 为 `true`）。

---

## 🧩 高级用法

### 自定义通知通道

如果你想接入自己的通知系统（如企业微信、飞书、短信等），可以实现 `ChannelInterface` 接口：

```php
<?php

use PhpDingMonitor\Channels\ChannelInterface;

class FeishuChannel implements ChannelInterface
{
    private string $webhook;

    public function __construct(string $webhook)
    {
        $this->webhook = $webhook;
    }

    public function send(string $title, string $content): bool
    {
        // 自定义发送逻辑，例如调用飞书机器人 API
        $payload = [
            'msg_type' => 'interactive',
            'card' => [
                'header' => [
                    'title' => ['tag' => 'plain_text', 'content' => $title],
                ],
                'elements' => [
                    ['tag' => 'div', 'text' => ['tag' => 'lark_md', 'content' => $content]],
                ],
            ],
        ];

        $client = new \GuzzleHttp\Client();
        $response = $client->post($this->webhook, [
            'json' => $payload,
            'timeout' => 10,
        ]);

        return $response->getStatusCode() === 200;
    }
}
```

然后设置自定义通道：

```php
<?php

use PhpDingMonitor\PhpDingMonitor;

// 先初始化 SDK
PhpDingMonitor::init([
    'enabled' => true,
    'channel' => 'robot',  // 占位，会被自定义通道覆盖
    'robot' => ['webhook' => '', 'secret' => ''],
]);

// 设置自定义通道
$handler = PhpDingMonitor::getInstance();
$handler->setChannel(new FeishuChannel('https://open.feishu.cn/open-apis/bot/v2/hook/xxx'));
```

### 多环境配置

根据不同环境使用不同配置：

```php
<?php

// config/php-ding-monitor.php (Laravel 示例)

$env = env('APP_ENV', 'production');

return [
    'enabled' => $env !== 'testing',
    'environments' => ['production', 'staging'],

    // 生产环境用工作通知，其他环境用群机器人
    'channel' => $env === 'production' ? 'work_notice' : 'robot',

    'robot' => [
        'webhook' => env('ding_ROBOT_WEBHOOK', ''),
        'secret'  => env('ding_ROBOT_SECRET', ''),
        'at_mobiles' => $env === 'staging' ? ['13800138000'] : [],
        'at_all' => false,
    ],

    'work_notice' => [
        'corp_id'    => env('ding_CORP_ID', ''),
        'app_key'    => env('ding_APP_KEY', ''),
        'app_secret' => env('ding_APP_SECRET', ''),
        'agent_id'   => env('ding_AGENT_ID', ''),
        'userid_list' => $env === 'production'
            ? ['user001', 'user002']      // 生产环境通知运维
            : ['user003'],                // 预发环境只通知开发
    ],
];
```

### 与已有异常处理共存

本 SDK 的设计理念是「**只上报，不拦截**」。无论你使用中间件方式还是 Trait 方式，SDK 都会在发送通知后继续抛出异常，让框架原有的异常处理器正常执行。

这意味着：
- ✅ 你已有的异常处理逻辑完全不受影响
- ✅ Laravel 的 `Handler.php`、Yii2 的 `ErrorHandler` 仍会正常工作
- ✅ 接口返回的 HTTP 状态码、错误页面都不会改变
- ✅ 通知发送失败（网络超时、配置错误等）只会写日志，不会导致接口报错

```php
<?php

// Laravel 示例：同时保留原有的 report 逻辑
public function register(): void
{
    // 原有的 reportable 回调
    $this->reportable(function (Throwable $e) {
        // 你的原有逻辑，例如上报到 Sentry、Bugsnag 等
        \Sentry\captureException($e);
    });

    // 新增钉钉通知
    $this->reportable(function (Throwable $e) {
        $this->reportToDing($e);
    });
}
```

---

## ❓ 常见问题 FAQ

### Q: 为什么收不到通知？

请按以下清单逐一排查：

1. ✅ **确认 `enabled` 为 `true`** — 检查配置文件中 `enabled` 的值
2. ✅ **确认当前环境在 `environments` 列表中** — 例如本地开发环境是 `local`，而配置中只写了 `['production']`
3. ✅ **确认 Webhook/密钥配置正确** — 检查 `webhook` 和 `secret` 是否复制完整，特别是 Secret 不要遗漏 `SEC` 前缀
4. ✅ **检查频率限制是否被触发** — 同一异常在短时间内只发 3 条，等 5 分钟后再试
5. ✅ **检查是否被忽略规则过滤** — 查看异常类是否在 `ignore_exceptions` 中，或 HTTP 状态码是否在 `ignore_http_codes` 中
6. ✅ **查看框架日志** — 搜索「钉钉异常通知发送失败」相关日志，查看具体错误原因
7. ✅ **确认钉钉机器人未被禁言** — 检查群设置中机器人是否正常工作

### Q: 如何只在生产环境发送？

```php
<?php

return [
    'environments' => ['production'],
];
```

只有 `APP_ENV=production`（Laravel）或 `app_env=production`（ThinkPHP）时才会发送。开发环境和测试环境自动静默。

如果你想临时在本地测试，可以临时修改：

```php
<?php

return [
    'environments' => ['local', 'production'],
];
```

测试完成后记得改回 `['production']`。

### Q: 如何忽略特定异常？

在配置中添加：

```php
<?php

return [
    'ignore_exceptions' => [
        \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,  // 忽略 404
        \Illuminate\Validation\ValidationException::class,                     // 忽略表单验证失败
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,           // 忽略模型找不到
    ],
    'ignore_http_codes' => [404, 422, 401],
];
```

### Q: 通知发送失败会影响接口响应吗？

**不会。** 这是本 SDK 的核心设计原则之一。

所有通知发送逻辑都包裹在 try-catch 中：

```php
try {
    $channel->send($message['title'], $message['content']);
} catch (\Throwable $channelException) {
    // 通知发送失败不影响主流程
    if ($this->logger) {
        $this->logger->error('钉钉异常通知发送失败：' . $channelException->getMessage());
    }
}
```

即使钉钉服务器宕机、Webhook 配置错误、网络超时，你的接口仍能正常返回，用户完全无感知。

### Q: 如何测试通知是否配置正确？

**方式一：创建测试路由/控制器**

```php
<?php

// Laravel
Route::get('/test-ding', function () {
    throw new \RuntimeException('这是一条测试消息，收到说明配置成功！');
});

// ThinkPHP
public function testDing()
{
    throw new \RuntimeException('这是一条测试消息，收到说明配置成功！');
}
```

**方式二：手动调用 API 测试**

```php
<?php

use PhpDingMonitor\PhpDingMonitor;

// 确保 SDK 已初始化
PhpDingMonitor::capture(new \RuntimeException('手动测试消息'));
```

**方式三：使用无框架模式快速验证**

创建一个 `test_ding.php` 文件：

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use PhpDingMonitor\PhpDingMonitor;

PhpDingMonitor::init([
    'enabled' => true,
    'environments' => ['production'],
    'channel' => 'robot',
    'robot' => [
        'webhook' => 'https://oapi.dingtalk.com/robot/send?access_token=你的token',
        'secret'  => 'SEC你的密钥',
        'at_mobiles' => ['13800138000'],
    ],
]);

PhpDingMonitor::capture(new \RuntimeException('🧪 测试消息：如果收到这条消息，说明配置完全正确！'));

echo "测试消息已发送，请检查钉钉。\n";
```

然后在命令行运行：`php test_ding.php`

### Q: 频率限制的缓存文件在哪里？

频率限制使用文件缓存，缓存目录为：

```
{sys_get_temp_dir()}/php-ding-monitor/
```

在 Linux 上通常是 `/tmp/php-ding-monitor/`，在 Windows 上通常是 `C:\Windows\Temp\php-ding-monitor\`。

缓存文件名格式为 `md5(异常类名|路由).json`，例如：`a1b2c3d4.json`。

如需立即清除频率限制缓存，直接删除该目录下的所有 `.json` 文件即可：

```bash
# Linux/Mac
rm -f /tmp/php-ding-monitor/*.json

# Windows PowerShell
Remove-Item -Path "$env:TEMP\php-ding-monitor\*.json" -Force
```

### Q: 可以同时使用工作通知和群机器人吗？

当前版本暂不支持同时发送双通道。如需此功能，可自定义 Channel 实现 `ChannelInterface`，在 `send()` 方法中同时调用两个通道：

```php
<?php

use PhpDingMonitor\Channels\ChannelInterface;
use PhpDingMonitor\Channels\RobotChannel;
use PhpDingMonitor\Channels\WorkNoticeChannel;

class DualChannel implements ChannelInterface
{
    public function send(string $title, string $content): bool
    {
        $robot = new RobotChannel([
            'webhook' => 'https://...',
            'secret'  => 'SEC...',
        ]);
        $work = new WorkNoticeChannel([
            'corp_id' => '...',
            'app_key' => '...',
            'app_secret' => '...',
            'agent_id' => '...',
            'userid_list' => ['user001'],
        ]);

        $robotOk = $robot->send($title, $content);
        $workOk = $work->send($title, $content);

        return $robotOk || $workOk;
    }
}
```

---

## 📄 许可证

本 SDK 基于 [MIT](LICENSE) 协议开源。
