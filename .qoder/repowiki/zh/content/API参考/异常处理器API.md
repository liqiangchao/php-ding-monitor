# 异常处理器API

<cite>
**本文档引用的文件**
- [ExceptionHandler.php](file://src/Core/ExceptionHandler.php)
- [MessageFormatter.php](file://src/Core/MessageFormatter.php)
- [RateLimiter.php](file://src/Core/RateLimiter.php)
- [ChannelInterface.php](file://src/Channels/ChannelInterface.php)
- [RobotChannel.php](file://src/Channels/RobotChannel.php)
- [WorkNoticeChannel.php](file://src/Channels/WorkNoticeChannel.php)
- [DingExceptionNotifier.php](file://src/DingExceptionNotifier.php)
- [ding-exception-notifier.php](file://config/ding-exception-notifier.php)
- [ServiceProvider.php](file://src/Adapters/Laravel/ServiceProvider.php)
- [Middleware.php](file://src/Adapters/Laravel/Middleware.php)
- [ConfigurationException.php](file://src/Exceptions/ConfigurationException.php)
- [NotifierException.php](file://src/Exceptions/NotifierException.php)
- [composer.json](file://composer.json)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构概览](#架构概览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考虑](#性能考虑)
8. [故障排除指南](#故障排除指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介

DingExceptionNotifier 是一个PHP异常监控SDK，专门用于在接口异常发生时自动发送钉钉通知。该SDK提供了灵活的异常处理机制，支持多种通知渠道（钉钉群机器人和工作通知），具备频率限制、环境控制、忽略规则等高级功能。

本项目的核心是 ExceptionHandler 类，它负责：
- 判断异常是否需要通知
- 格式化异常信息为钉钉Markdown消息
- 选择合适的通知通道发送消息
- 实施频率限制和环境控制
- 记录异常日志

## 项目结构

```mermaid
graph TB
subgraph "核心模块"
EH[ExceptionHandler<br/>异常处理器]
MF[MessageFormatter<br/>消息格式化器]
RL[RateLimiter<br/>频率限制器]
end
subgraph "通知通道"
CI[ChannelInterface<br/>通道接口]
RC[RobotChannel<br/>群机器人通道]
WC[WorkNoticeChannel<br/>工作通知通道]
end
subgraph "适配器层"
SP[Laravel ServiceProvider<br/>服务提供者]
MW[Laravel Middleware<br/>中间件]
end
subgraph "配置与异常"
CFG[配置文件]
CE[ConfigurationException<br/>配置异常]
NE[NotifierException<br/>通知异常基类]
end
EH --> MF
EH --> RL
EH --> CI
CI --> RC
CI --> WC
SP --> EH
MW --> EH
CFG --> EH
CE --> EH
NE --> CE
```

**图表来源**
- [ExceptionHandler.php:15-260](file://src/Core/ExceptionHandler.php#L15-L260)
- [ChannelInterface.php:8-19](file://src/Channels/ChannelInterface.php#L8-L19)
- [ServiceProvider.php:14-58](file://src/Adapters/Laravel/ServiceProvider.php#L14-L58)

**章节来源**
- [ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)
- [composer.json:16-26](file://composer.json#L16-L26)

## 核心组件

### ExceptionHandler 类

ExceptionHandler 是整个SDK的核心类，实现了完整的异常处理生命周期管理。

#### 主要属性

| 属性名 | 类型 | 默认值 | 描述 |
|--------|------|--------|------|
| `$config` | array | - | 配置数组，包含所有运行参数 |
| `$rateLimiter` | RateLimiter | - | 频率限制器实例 |
| `$logger` | LoggerInterface | null | PSR日志接口实例 |
| `$channel` | ChannelInterface | null | 自定义通知通道实例 |
| `$environment` | string | 'production' | 当前运行环境 |

#### 构造函数

**方法签名**: `__construct(array $config, ?LoggerInterface $logger = null)`

**参数说明**:
- `$config`: 配置数组，必需参数
- `$logger`: PSR日志接口实例，可选参数

**异常抛出**: 不抛出异常

**章节来源**
- [ExceptionHandler.php:29-34](file://src/Core/ExceptionHandler.php#L29-L34)

#### 公共方法

##### handle() - 主处理方法

**方法签名**: `handle(Throwable $e, $request = null): void`

**功能描述**: 执行完整的异常处理流程，包括启用检查、忽略规则、请求数据提取、频率限制、消息格式化和通知发送。

**参数说明**:
- `$e`: Throwable 异常对象，必需
- `$request`: mixed 请求对象或数组，可为null

**返回值**: void

**处理流程**:
1. 检查是否启用通知
2. 检查是否在忽略列表中
3. 提取请求数据
4. 频率限制检查
5. 格式化消息
6. 发送通知
7. 可选写入日志

**异常抛出**: 不抛出异常（通知发送失败会被内部捕获）

**章节来源**
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)

##### setEnvironment() - 设置环境

**方法签名**: `setEnvironment(string $env): void`

**功能描述**: 设置当前运行环境，影响通知启用状态。

**参数说明**:
- `$env`: string 环境名称，如 'production'、'local'

**返回值**: void

**章节来源**
- [ExceptionHandler.php:42-45](file://src/Core/ExceptionHandler.php#L42-L45)

##### setChannel() - 设置自定义通道

**方法签名**: `setChannel(ChannelInterface $channel): void`

**功能描述**: 设置自定义通知通道，用于测试或扩展。

**参数说明**:
- `$channel`: ChannelInterface 通道实例

**返回值**: void

**章节来源**
- [ExceptionHandler.php:53-56](file://src/Core/ExceptionHandler.php#L53-L56)

#### 私有方法

##### isEnabled() - 启用检查

**方法签名**: `isEnabled(): bool`

**功能描述**: 检查当前环境是否启用异常通知。

**返回值**: bool

**章节来源**
- [ExceptionHandler.php:111-120](file://src/Core/ExceptionHandler.php#L111-L120)

##### shouldIgnore() - 忽略规则检查

**方法签名**: `shouldIgnore(Throwable $e): bool`

**功能描述**: 检查异常是否应该被忽略。

**返回值**: bool

**检查逻辑**:
1. 检查异常类是否在忽略列表中
2. 检查HTTP状态码是否在忽略列表中（适用于实现特定接口的异常）

**章节来源**
- [ExceptionHandler.php:128-148](file://src/Core/ExceptionHandler.php#L128-L148)

##### resolveChannel() - 通道解析

**方法签名**: `resolveChannel(): ChannelInterface`

**功能描述**: 根据配置解析通知通道实例。

**返回值**: ChannelInterface

**异常抛出**: ConfigurationException 当通道类型不受支持时

**章节来源**
- [ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)

##### extractRequestData() - 请求数据提取

**方法签名**: `extractRequestData($request): array`

**功能描述**: 从不同类型的请求对象中提取统一格式的数据。

**支持的请求类型**:
- null: 返回空数组
- 数组: 直接返回标准化后的数组
- PSR-7 ServerRequestInterface: 提取方法、URL、参数、头部
- Laravel Request: 提取方法、URL、参数、头部

**返回值**: array

**章节来源**
- [ExceptionHandler.php:183-234](file://src/Core/ExceptionHandler.php#L183-L234)

##### writeLog() - 日志写入

**方法签名**: `writeLog(Throwable $e, array $requestData): void`

**功能描述**: 将异常信息写入日志。

**返回值**: void

**章节来源**
- [ExceptionHandler.php:243-258](file://src/Core/ExceptionHandler.php#L243-L258)

## 架构概览

```mermaid
sequenceDiagram
participant App as 应用程序
participant EH as ExceptionHandler
participant RL as RateLimiter
participant MF as MessageFormatter
participant CH as ChannelInterface
participant RC as RobotChannel
participant WC as WorkNoticeChannel
participant LG as LoggerInterface
App->>EH : handle(exception, request)
EH->>EH : isEnabled()
EH->>EH : shouldIgnore()
EH->>EH : extractRequestData()
EH->>RL : attempt(class, route)
RL-->>EH : bool
EH->>MF : format(exception, requestData, env)
MF-->>EH : message array
EH->>CH : resolveChannel()
CH->>RC : new RobotChannel()
CH->>WC : new WorkNoticeChannel()
CH-->>EH : ChannelInterface
EH->>CH : send(title, content)
CH-->>EH : success/failure
EH->>LG : writeLog() (可选)
EH-->>App : complete
```

**图表来源**
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)
- [RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)

## 详细组件分析

### 配置系统

#### 配置文件结构

| 配置项 | 类型 | 默认值 | 描述 |
|--------|------|--------|------|
| `enabled` | bool | true | 是否启用异常通知 |
| `environments` | array | ['production'] | 生效环境列表 |
| `channel` | string | 'robot' | 通知通道类型 ('robot' 或 'work_notice') |
| `ignore_exceptions` | array | [] | 忽略的异常类列表 |
| `ignore_http_codes` | array | [404] | 忽略的HTTP状态码 |
| `rate_limit.enabled` | bool | true | 是否启用频率限制 |
| `rate_limit.ttl_minutes` | int | 5 | 频率限制时间窗口（分钟） |
| `rate_limit.max_attempts` | int | 3 | 时间窗口内的最大尝试次数 |
| `log_enabled` | bool | true | 是否写入日志 |
| `log_channel` | string/null | null | 日志频道名称 |
| `work_notice.*` | array | - | 工作通知配置参数 |
| `robot.*` | array | - | 群机器人配置参数 |

**章节来源**
- [ding-exception-notifier.php:3-47](file://config/ding-exception-notifier.php#L3-L47)

#### 配置加载机制

```mermaid
flowchart TD
Start([应用启动]) --> LoadConfig["加载配置文件"]
LoadConfig --> MergeEnv["合并环境变量"]
MergeEnv --> InitHandler["初始化ExceptionHandler"]
InitHandler --> SetEnv["设置运行环境"]
SetEnv --> Ready([准备就绪])
Ready --> HandleException["处理异常"]
HandleException --> CheckEnabled{"启用检查"}
CheckEnabled --> |否| Skip([跳过通知])
CheckEnabled --> |是| CheckIgnore{"忽略检查"}
CheckIgnore --> |是| Skip
CheckIgnore --> |否| Process([处理流程])
```

**图表来源**
- [ServiceProvider.php:22-42](file://src/Adapters/Laravel/ServiceProvider.php#L22-L42)
- [DingExceptionNotifier.php:21-24](file://src/DingExceptionNotifier.php#L21-L24)

**章节来源**
- [ServiceProvider.php:22-42](file://src/Adapters/Laravel/ServiceProvider.php#L22-L42)
- [DingExceptionNotifier.php:21-24](file://src/DingExceptionNotifier.php#L21-L24)

### 通知通道系统

#### 通道接口设计

```mermaid
classDiagram
class ChannelInterface {
<<interface>>
+send(title : string, content : string) bool
}
class RobotChannel {
-webhook : string
-secret : string
-atMobiles : array
-atAll : bool
-httpClient : Client
+__construct(config : array)
+send(title : string, content : string) bool
-buildWebhookUrl() string
}
class WorkNoticeChannel {
-corpId : string
-appKey : string
-appSecret : string
-agentId : string
-userIdList : array
-httpClient : Client
+__construct(config : array)
+send(title : string, content : string) bool
-getAccessToken() string
}
ChannelInterface <|.. RobotChannel
ChannelInterface <|.. WorkNoticeChannel
```

**图表来源**
- [ChannelInterface.php:8-19](file://src/Channels/ChannelInterface.php#L8-L19)
- [RobotChannel.php:10-91](file://src/Channels/RobotChannel.php#L10-L91)
- [WorkNoticeChannel.php:10-107](file://src/Channels/WorkNoticeChannel.php#L10-L107)

#### 通道选择逻辑

```mermaid
flowchart TD
ResolveChannel["resolveChannel()"] --> CheckCustom{"自定义通道已设置?"}
CheckCustom --> |是| ReturnCustom["返回自定义通道"]
CheckCustom --> |否| GetChannelType["获取配置的通道类型"]
GetChannelType --> CheckType{"通道类型"}
CheckType --> |"work_notice"| CreateWorkNotice["创建WorkNoticeChannel"]
CheckType --> |"robot"| CreateRobot["创建RobotChannel"]
CheckType --> |其他| ThrowError["抛出ConfigurationException"]
CreateWorkNotice --> ReturnChannel["返回WorkNoticeChannel"]
CreateRobot --> ReturnChannel
ReturnCustom --> End([完成])
ReturnChannel --> End
ThrowError --> End
```

**图表来源**
- [ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)

**章节来源**
- [ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)

### 消息格式化系统

#### 消息格式化器

MessageFormatter 负责将异常信息转换为钉钉Markdown格式的消息。

**消息结构**:
- 标题: ⚠️ 接口异常告警
- 内容包含:
  - 异常基本信息（类名、代码、消息、文件位置）
  - 请求信息（方法、URL、参数摘要）
  - 堆栈跟踪摘要
  - 时间和环境信息

**章节来源**
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)

### 频率限制系统

#### RateLimiter 设计

```mermaid
classDiagram
class RateLimiter {
-enabled : bool
-ttlMinutes : int
-maxAttempts : int
-cacheDir : string
+__construct(config : array)
+attempt(exceptionClass : string, route : string) bool
-getCacheKey(class : string, route : string) string
-cleanup(file : string, ttl : int) array
}
note for RateLimiter "基于文件缓存实现\n每个异常类+路由组合独立计数\n支持TTL过期清理"
```

**图表来源**
- [RateLimiter.php:8-99](file://src/Core/RateLimiter.php#L8-L99)

**章节来源**
- [RateLimiter.php:18-58](file://src/Core/RateLimiter.php#L18-L58)

## 依赖关系分析

### 外部依赖

```mermaid
graph TB
subgraph "外部包依赖"
PSR[psr/log ^1.0|^2.0|^3.0<br/>PSR日志接口]
Guzzle[guzzlehttp/guzzle ^7.0<br/>HTTP客户端]
end
subgraph "内部模块"
EH[ExceptionHandler]
MF[MessageFormatter]
RL[RateLimiter]
RC[RobotChannel]
WC[WorkNoticeChannel]
end
EH --> PSR
EH --> RL
MF --> EH
RL --> EH
RC --> Guzzle
WC --> Guzzle
```

**图表来源**
- [composer.json:8-12](file://composer.json#L8-L12)

### 内部依赖关系

```mermaid
graph LR
EH[ExceptionHandler] --> MF[MessageFormatter]
EH --> RL[RateLimiter]
EH --> CI[ChannelInterface]
CI --> RC[RobotChannel]
CI --> WC[WorkNoticeChannel]
EH --> CE[ConfigurationException]
CE --> NE[NotifierException]
```

**图表来源**
- [ExceptionHandler.php:5-9](file://src/Core/ExceptionHandler.php#L5-L9)

**章节来源**
- [composer.json:8-12](file://composer.json#L8-L12)

## 性能考虑

### 性能特性

1. **异步非阻塞**: 通知发送失败不会影响主业务流程
2. **频率限制**: 防止重复异常导致的频繁通知
3. **文件缓存**: 使用临时目录存储频率限制状态
4. **HTTP超时**: 钉钉API调用设置合理的超时时间

### 优化建议

1. **缓存策略**: 对于高频异常，考虑使用更高效的缓存存储
2. **批量处理**: 对于大量异常，考虑批量发送机制
3. **连接池**: 复用HTTP客户端连接
4. **日志级别**: 在生产环境中适当调整日志级别

## 故障排除指南

### 常见问题及解决方案

#### 1. 未初始化异常

**问题**: 调用 `DingExceptionNotifier::capture()` 时抛出未初始化异常

**原因**: 尚未调用 `DingExceptionNotifier::init()`

**解决方案**: 
```php
// 无框架模式
$config = require 'config/ding-exception-notifier.php';
DingExceptionNotifier::init($config);

// 框架模式（Laravel）
// 通过服务提供者自动初始化
```

**章节来源**
- [DingExceptionNotifier.php:45-52](file://src/DingExceptionNotifier.php#L45-L52)

#### 2. 通知通道配置错误

**问题**: 抛出 `ConfigurationException`

**原因**: 配置的通道类型不受支持

**解决方案**: 检查配置文件中的 `channel` 参数，确保值为 'robot' 或 'work_notice'

**章节来源**
- [ExceptionHandler.php:173](file://src/Core/ExceptionHandler.php#L173)

#### 3. 钉钉API调用失败

**问题**: 通知发送失败但不抛出异常

**原因**: 通知发送异常被内部捕获

**解决方案**: 
1. 检查日志输出
2. 验证钉钉配置参数
3. 确认网络连接

**章节来源**
- [ExceptionHandler.php:93-98](file://src/Core/ExceptionHandler.php#L93-L98)

#### 4. 频率限制问题

**问题**: 异常通知被限制发送

**原因**: 超过频率限制阈值

**解决方案**: 
1. 调整 `rate_limit.max_attempts` 和 `rate_limit.ttl_minutes`
2. 检查异常是否合理重试

**章节来源**
- [RateLimiter.php:50-57](file://src/Core/RateLimiter.php#L50-L57)

## 结论

DingExceptionNotifier 提供了一个完整、灵活且易于使用的异常监控解决方案。其核心优势包括：

1. **模块化设计**: 清晰的职责分离和接口抽象
2. **配置灵活**: 支持多种配置方式和运行环境
3. **扩展性强**: 支持自定义通知通道和异常处理逻辑
4. **稳定性好**: 完善的错误处理和降级机制
5. **性能优化**: 频率限制和异步处理机制

该SDK适合在各种PHP应用中集成，特别是需要实时异常监控和通知的生产环境。

## 附录

### 使用示例

#### 基础使用

```php
// 初始化
$config = [
    'enabled' => true,
    'channel' => 'robot',
    'robot' => [
        'webhook' => 'your_webhook_url',
        'secret' => 'your_secret'
    ]
];

DingExceptionNotifier::init($config);

// 捕获异常
try {
    // 业务代码
} catch (Throwable $e) {
    DingExceptionNotifier::capture($e);
}
```

#### Laravel 框架集成

```php
// 在 Laravel 中，通过中间件自动捕获异常
// 在 app/Http/Kernel.php 中添加中间件
protected $middlewareGroups = [
    'web' => [
        // ... 其他中间件
        \DingExceptionNotifier\Adapters\Laravel\Middleware::class,
    ],
];
```

### 最佳实践

1. **配置管理**: 使用环境变量管理敏感配置
2. **环境隔离**: 为不同环境配置不同的通知策略
3. **频率控制**: 合理设置频率限制参数
4. **日志记录**: 启用日志记录以便问题追踪
5. **错误处理**: 在业务代码中妥善处理异常
6. **监控告警**: 建立完善的监控和告警机制