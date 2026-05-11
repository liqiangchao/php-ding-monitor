# 静态入口API

<cite>
**本文档引用的文件**
- [DingExceptionNotifier.php](file://src/DingExceptionNotifier.php)
- [ExceptionHandler.php](file://src/Core/ExceptionHandler.php)
- [MessageFormatter.php](file://src/Core/MessageFormatter.php)
- [RateLimiter.php](file://src/Core/RateLimiter.php)
- [ChannelInterface.php](file://src/Channels/ChannelInterface.php)
- [RobotChannel.php](file://src/Channels/RobotChannel.php)
- [WorkNoticeChannel.php](file://src/Channels/WorkNoticeChannel.php)
- [ding-exception-notifier.php](file://config/ding-exception-notifier.php)
- [README.md](file://README.md)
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

## 简介

DingExceptionNotifier 是一款轻量级的 PHP SDK，用于自动捕获接口异常并通过钉钉进行实时告警通知。该 SDK 提供了静态入口类 API，支持两种钉钉通知通道（工作通知和群机器人），内置频率限制防止消息轰炸，并提供对 Laravel、Yii2、ThinkPHP 等主流框架的无缝集成方案。

## 项目结构

该项目采用模块化的架构设计，主要包含以下核心模块：

```mermaid
graph TB
subgraph "核心模块"
A[DingExceptionNotifier.php<br/>静态入口类]
B[ExceptionHandler.php<br/>核心异常处理器]
C[MessageFormatter.php<br/>消息格式化器]
D[RateLimiter.php<br/>频率限制器]
end
subgraph "通道模块"
E[ChannelInterface.php<br/>通道接口]
F[RobotChannel.php<br/>群机器人通道]
G[WorkNoticeChannel.php<br/>工作通知通道]
end
subgraph "配置模块"
H[ding-exception-notifier.php<br/>配置文件]
end
subgraph "框架适配器"
I[Laravel适配器]
J[Yii2适配器]
K[ThinkPHP适配器]
end
A --> B
B --> C
B --> D
B --> E
E --> F
E --> G
A --> H
I --> A
J --> A
K --> A
```

**图表来源**
- [DingExceptionNotifier.php:1-65](file://src/DingExceptionNotifier.php#L1-L65)
- [ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)
- [ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)

**章节来源**
- [composer.json:1-27](file://composer.json#L1-L27)
- [README.md:350-376](file://README.md#L350-L376)

## 核心组件

### 静态入口类 DingExceptionNotifier

DingExceptionNotifier 类是整个 SDK 的核心入口点，提供了四个静态方法来管理异常监控功能：

1. **init()** - 初始化异常处理器
2. **capture()** - 捕获异常并发送通知
3. **getInstance()** - 获取处理器实例
4. **setInstance()** - 设置已有实例

**章节来源**
- [DingExceptionNotifier.php:11-63](file://src/DingExceptionNotifier.php#L11-L63)

## 架构概览

```mermaid
classDiagram
class DingExceptionNotifier {
-static ExceptionHandler instance
+static init(config : array) void
+static capture(e : Throwable, request = null) void
+static getInstance() ExceptionHandler
+static setInstance(handler : ExceptionHandler) void
}
class ExceptionHandler {
-array config
-RateLimiter rateLimiter
-LoggerInterface logger
-ChannelInterface channel
-string environment
+__construct(config : array, logger = null)
+setEnvironment(env : string) void
+setChannel(channel : ChannelInterface) void
+handle(e : Throwable, request = null) void
-isEnabled() bool
-shouldIgnore(e : Throwable) bool
-resolveChannel() ChannelInterface
-extractRequestData(request) array
-writeLog(e : Throwable, requestData : array) void
}
class MessageFormatter {
+format(e : Throwable, requestData : array, framework : string) array
-getStackTraceSummary(e : Throwable, lines : int) string
}
class RateLimiter {
-bool enabled
-int ttlMinutes
-int maxAttempts
-string cacheDir
+__construct(config : array)
+attempt(exceptionClass : string, route : string) bool
-getCacheKey(class : string, route : string) string
-cleanup(file : string, ttl : int) array
}
class ChannelInterface {
<<interface>>
+send(title : string, content : string) bool
}
class RobotChannel {
-string webhook
-string secret
-array atMobiles
-bool atAll
-Client httpClient
+__construct(config : array)
+send(title : string, content : string) bool
-buildWebhookUrl() string
}
class WorkNoticeChannel {
-string corpId
-string appKey
-string appSecret
-string agentId
-array userIdList
-Client httpClient
+__construct(config : array)
+send(title : string, content : string) bool
-getAccessToken() string
}
DingExceptionNotifier --> ExceptionHandler : "创建/管理"
ExceptionHandler --> MessageFormatter : "使用"
ExceptionHandler --> RateLimiter : "使用"
ExceptionHandler --> ChannelInterface : "使用"
ChannelInterface <|.. RobotChannel : "实现"
ChannelInterface <|.. WorkNoticeChannel : "实现"
```

**图表来源**
- [DingExceptionNotifier.php:11-63](file://src/DingExceptionNotifier.php#L11-L63)
- [ExceptionHandler.php:15-259](file://src/Core/ExceptionHandler.php#L15-L259)
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)

## 详细组件分析

### 静态入口类 API 详解

#### init() 初始化方法

**方法签名**: `public static function init(array $config): void`

**功能描述**: 初始化异常处理器，创建并存储 ExceptionHandler 实例

**参数说明**:
- `$config: array` - 完整配置数组，包含所有必要的 SDK 配置选项

**返回值**: `void` - 无返回值

**异常处理**: 
- 无直接异常抛出
- 配置验证在 ExceptionHandler 构造函数中进行

**使用场景**:
- 无框架模式下的首次初始化
- 手动控制异常处理器生命周期
- 框架适配器内部使用

**章节来源**
- [DingExceptionNotifier.php:21-24](file://src/DingExceptionNotifier.php#L21-L24)

#### capture() 异常捕获方法

**方法签名**: `public static function capture(\Throwable $e, $request = null): void`

**功能描述**: 捕获异常并发送通知到钉钉

**参数说明**:
- `$e: \Throwable` - 异常对象，必须实现 Throwable 接口
- `$request: mixed` - 请求对象，可为 null，默认为 null

**返回值**: `void` - 无返回值

**异常处理**:
- 调用内部 ExceptionHandler 实例的 handle 方法
- 不会抛出异常，即使通知发送失败也不会影响主流程

**使用场景**:
- 手动捕获异常并上报
- 业务代码中的异常处理
- 无框架模式下的异常监控

**章节来源**
- [DingExceptionNotifier.php:33-36](file://src/DingExceptionNotifier.php#L33-L36)

#### getInstance() 实例获取方法

**方法签名**: `public static function getInstance(): ExceptionHandler`

**功能描述**: 获取已初始化的 ExceptionHandler 实例

**参数说明**: 无参数

**返回值**: `ExceptionHandler` - 异常处理器实例

**异常处理**:
- 如果未初始化，抛出 `\RuntimeException`
- 异常消息："DingExceptionNotifier 尚未初始化，请先调用 DingExceptionNotifier::init($config)"

**使用场景**:
- 需要直接访问 ExceptionHandler 功能时
- 框架适配器内部使用
- 自定义异常处理逻辑

**章节来源**
- [DingExceptionNotifier.php:45-52](file://src/DingExceptionNotifier.php#L45-L52)

#### setInstance() 实例设置方法

**方法签名**: `public static function setInstance(ExceptionHandler $handler): void`

**功能描述**: 设置已有的 ExceptionHandler 实例

**参数说明**:
- `$handler: ExceptionHandler` - 异常处理器实例

**返回值**: `void` - 无返回值

**异常处理**: 无异常抛出

**使用场景**:
- 框架适配器内部使用
- 测试环境中的实例注入
- 自定义异常处理器替换

**章节来源**
- [DingExceptionNotifier.php:60-63](file://src/DingExceptionNotifier.php#L60-L63)

### 核心异常处理器 ExceptionHandler

#### 处理流程

```mermaid
flowchart TD
Start([开始处理异常]) --> CheckEnabled["检查是否启用"]
CheckEnabled --> Enabled{"已启用?"}
Enabled --> |否| End1([结束])
Enabled --> |是| CheckIgnore["检查忽略规则"]
CheckIgnore --> ShouldIgnore{"需要忽略?"}
ShouldIgnore --> |是| End2([结束])
ShouldIgnore --> |否| ExtractData["提取请求数据"]
ExtractData --> RateLimit["频率限制检查"]
RateLimit --> CanSend{"可以发送?"}
CanSend --> |否| End3([结束])
CanSend --> |是| FormatMsg["格式化消息"]
FormatMsg --> ResolveChannel["解析通知通道"]
ResolveChannel --> SendNotify["发送通知"]
SendNotify --> WriteLog["写入日志"]
WriteLog --> End([结束])
```

**图表来源**
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)

**章节来源**
- [ExceptionHandler.php:15-259](file://src/Core/ExceptionHandler.php#L15-L259)

### 通知通道系统

#### ChannelInterface 接口

```mermaid
classDiagram
class ChannelInterface {
<<interface>>
+send(title : string, content : string) bool
}
class RobotChannel {
-string webhook
-string secret
-array atMobiles
-bool atAll
-Client httpClient
+__construct(config : array)
+send(title : string, content : string) bool
-buildWebhookUrl() string
}
class WorkNoticeChannel {
-string corpId
-string appKey
-string appSecret
-string agentId
-array userIdList
-Client httpClient
+__construct(config : array)
+send(title : string, content : string) bool
-getAccessToken() string
}
ChannelInterface <|.. RobotChannel
ChannelInterface <|.. WorkNoticeChannel
```

**图表来源**
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [RobotChannel.php:10-91](file://src/Channels/RobotChannel.php#L10-L91)
- [WorkNoticeChannel.php:10-107](file://src/Channels/WorkNoticeChannel.php#L10-L107)

**章节来源**
- [ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)
- [WorkNoticeChannel.php:1-107](file://src/Channels/WorkNoticeChannel.php#L1-L107)

## 依赖关系分析

### 外部依赖

项目使用以下主要外部依赖：

```mermaid
graph LR
subgraph "核心依赖"
A[GuzzleHttp/Guzzle ^7.0<br/>HTTP客户端]
B[PSR Log ^1.0|^2.0|^3.0<br/>日志接口]
end
subgraph "开发依赖"
C[PHPUnit ^9.0|^10.0<br/>测试框架]
end
subgraph "项目模块"
D[DingExceptionNotifier<br/>主入口类]
E[ExceptionHandler<br/>核心处理器]
F[Channels<br/>通知通道]
G[Core<br/>核心功能]
end
D --> E
E --> F
E --> G
E --> A
E --> B
```

**图表来源**
- [composer.json:8-15](file://composer.json#L8-L15)

**章节来源**
- [composer.json:1-27](file://composer.json#L1-L27)

### 内部模块依赖

```mermaid
graph TB
subgraph "静态入口层"
A[DingExceptionNotifier]
end
subgraph "核心处理层"
B[ExceptionHandler]
C[MessageFormatter]
D[RateLimiter]
end
subgraph "通道层"
E[ChannelInterface]
F[RobotChannel]
G[WorkNoticeChannel]
end
subgraph "异常层"
H[ConfigurationException]
I[NotifierException]
end
A --> B
B --> C
B --> D
B --> E
E --> F
E --> G
B --> H
B --> I
```

**图表来源**
- [DingExceptionNotifier.php:5-6](file://src/DingExceptionNotifier.php#L5-L6)
- [ExceptionHandler.php:5-9](file://src/Core/ExceptionHandler.php#L5-L9)

**章节来源**
- [DingExceptionNotifier.php:1-65](file://src/DingExceptionNotifier.php#L1-L65)
- [ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)

## 性能考虑

### 频率限制机制

系统内置了基于文件缓存的频率限制器，防止异常风暴导致的消息轰炸：

- **默认配置**: 5分钟内最多3次通知
- **缓存策略**: 使用临时目录存储计数记录
- **清理机制**: 自动清理过期记录

### 异步处理

通知发送采用异步 HTTP 请求，不会阻塞主线程执行：

- **连接超时**: 5秒
- **请求超时**: 10秒
- **错误处理**: 捕获所有异常，不影响主流程

### 内存优化

- 使用静态属性存储单例实例
- 避免重复创建对象
- 合理的垃圾回收策略

## 故障排除指南

### 常见问题及解决方案

1. **未初始化异常**
   - **症状**: 调用 getInstance() 时抛出 RuntimeException
   - **原因**: 未调用 init() 方法初始化
   - **解决**: 确保先调用 DingExceptionNotifier::init($config)

2. **通知未发送**
   - **症状**: 异常发生但未收到钉钉消息
   - **可能原因**:
     - enabled 设置为 false
     - 当前环境不在 environments 列表中
     - 触发频率限制
     - 异常在 ignore_exceptions 列表中
   - **解决**: 检查配置文件和环境变量

3. **配置错误**
   - **症状**: 抛出 ConfigurationException
   - **原因**: 通道类型配置错误
   - **解决**: 检查 channel 配置项

**章节来源**
- [ExceptionHandler.php:173-174](file://src/Core/ExceptionHandler.php#L173-L174)
- [README.md:382-390](file://README.md#L382-L390)

### 配置验证

建议在初始化前验证配置的有效性：

```php
// 验证必需配置项
$requiredConfig = [
    'enabled',
    'environments',
    'channel',
    'rate_limit'
];

foreach ($requiredConfig as $item) {
    if (!isset($config[$item])) {
        throw new InvalidArgumentException("缺少必需配置项: {$item}");
    }
}

// 验证通道配置
if ($config['channel'] === 'robot' && empty($config['robot']['webhook'])) {
    throw new InvalidArgumentException("群机器人模式需要配置 webhook");
}

if ($config['channel'] === 'work_notice' && (empty($config['work_notice']['app_key']) || empty($config['work_notice']['app_secret']))) {
    throw new InvalidArgumentException("工作通知模式需要配置 app_key 和 app_secret");
}
```

## 结论

DingExceptionNotifier 提供了一个简洁而强大的静态入口 API，使得开发者可以在各种环境下轻松集成异常监控功能。其设计特点包括：

1. **简单易用**: 四个静态方法覆盖了所有核心功能
2. **灵活配置**: 支持多种通知通道和丰富的配置选项
3. **健壮性**: 内置频率限制和错误处理机制
4. **可扩展性**: 基于接口的设计便于扩展新的通知通道
5. **无侵入性**: 既支持无框架模式，也提供框架适配器

通过合理使用这些静态方法，开发者可以快速建立完善的异常监控体系，及时发现和处理生产环境中的问题。