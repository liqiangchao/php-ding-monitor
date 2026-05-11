# API参考

<cite>
**本文引用的文件**
- [DingExceptionNotifier.php](file://src/DingExceptionNotifier.php)
- [ExceptionHandler.php](file://src/Core/ExceptionHandler.php)
- [MessageFormatter.php](file://src/Core/MessageFormatter.php)
- [RateLimiter.php](file://src/Core/RateLimiter.php)
- [ChannelInterface.php](file://src/Channels/ChannelInterface.php)
- [RobotChannel.php](file://src/Channels/RobotChannel.php)
- [WorkNoticeChannel.php](file://src/Channels/WorkNoticeChannel.php)
- [NotifierException.php](file://src/Exceptions/NotifierException.php)
- [ConfigurationException.php](file://src/Exceptions/ConfigurationException.php)
- [ServiceProvider.php](file://src/Adapters/Laravel/ServiceProvider.php)
- [Middleware.php（Laravel）](file://src/Adapters/Laravel/Middleware.php)
- [Middleware.php（ThinkPHP）](file://src/Adapters/ThinkPHP/Middleware.php)
- [ErrorHandler.php（Yii2）](file://src/Adapters/Yii2/ErrorHandler.php)
- [ding-exception-notifier.php](file://config/ding-exception-notifier.php)
- [composer.json](file://composer.json)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能与稳定性考量](#性能与稳定性考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录：配置与示例](#附录配置与示例)

## 简介
本文件为“钉钉异常通知器”项目的完整API参考，覆盖以下内容：
- 静态入口类的全部公共方法签名、参数说明、返回值类型与使用示例
- 异常处理器的API接口、配置方法、处理流程与回调机制
- 通道接口及其实现的send()方法规范与参数要求
- 异常类的完整列表与用途说明
- 配置项详解与最佳实践建议
- 与主流框架（Laravel、ThinkPHP、Yii2）的集成要点

## 项目结构
该项目采用按功能域分层的组织方式，核心逻辑集中在src目录，包含：
- 核心模块：异常处理、消息格式化、频率限制
- 通道模块：通知通道接口与两种实现（群机器人、工作通知）
- 异常模块：SDK异常基类与配置异常
- 适配器模块：针对不同框架的集成组件
- 配置：默认配置文件
- 自动加载与框架集成：composer.json

```mermaid
graph TB
subgraph "核心"
EH["ExceptionHandler<br/>异常处理器"]
MF["MessageFormatter<br/>消息格式化"]
RL["RateLimiter<br/>频率限制"]
end
subgraph "通道"
CI["ChannelInterface<br/>通道接口"]
RC["RobotChannel<br/>群机器人"]
WC["WorkNoticeChannel<br/>工作通知"]
end
subgraph "入口与适配"
DE["DingExceptionNotifier<br/>静态入口"]
SP["Laravel ServiceProvider"]
LM["Laravel Middleware"]
TM["ThinkPHP Middleware"]
YE["Yii2 ErrorHandler"]
end
subgraph "异常"
NE["NotifierException<br/>SDK基类"]
CE["ConfigurationException<br/>配置异常"]
end
DE --> EH
EH --> MF
EH --> RL
EH --> CI
CI --> RC
CI --> WC
SP --> EH
LM --> DE
TM --> DE
YE --> DE
EH --> NE
EH --> CE
```

图表来源
- [DingExceptionNotifier.php:11-64](file://src/DingExceptionNotifier.php#L11-L64)
- [ExceptionHandler.php:15-259](file://src/Core/ExceptionHandler.php#L15-L259)
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [RobotChannel.php:10-90](file://src/Channels/RobotChannel.php#L10-L90)
- [WorkNoticeChannel.php:10-106](file://src/Channels/WorkNoticeChannel.php#L10-L106)
- [NotifierException.php:10-12](file://src/Exceptions/NotifierException.php#L10-L12)
- [ConfigurationException.php:8-10](file://src/Exceptions/ConfigurationException.php#L8-L10)
- [ServiceProvider.php:14-57](file://src/Adapters/Laravel/ServiceProvider.php#L14-L57)
- [Middleware.php（Laravel）:13-32](file://src/Adapters/Laravel/Middleware.php#L13-L32)
- [Middleware.php（ThinkPHP）:13-32](file://src/Adapters/ThinkPHP/Middleware.php#L13-L32)
- [ErrorHandler.php（Yii2）:12-33](file://src/Adapters/Yii2/ErrorHandler.php#L12-L33)

章节来源
- [composer.json:16-25](file://composer.json#L16-L25)

## 核心组件
本节对关键API进行逐项说明，便于快速查阅与集成。

- 静态入口类：DingExceptionNotifier
  - init(config: array): void
    - 作用：在无框架模式下手动初始化异常处理器
    - 参数：完整配置数组
    - 返回：无
    - 使用场景：独立脚本、非框架环境
    - 示例路径：[示例：无框架初始化:21-24](file://src/DingExceptionNotifier.php#L21-L24)
  - capture(e: Throwable, request = null): void
    - 作用：捕获异常并触发通知流程
    - 参数：
      - e: 异常对象（Throwable）
      - request: 请求对象或数组，可为null（兼容PSR-7、Laravel Request、关联数组等）
    - 返回：无
    - 使用场景：手动上报或框架中间件捕获
    - 示例路径：[示例：Laravel中间件捕获:27-30](file://src/Adapters/Laravel/Middleware.php#L27-L30)
  - getInstance(): ExceptionHandler
    - 作用：获取已初始化的处理器实例；未初始化时抛出运行时异常
    - 返回：异常处理器实例
    - 异常：未初始化时抛出运行时异常
    - 示例路径：[示例：获取实例并调用:45-52](file://src/DingExceptionNotifier.php#L45-L52)
  - setInstance(handler: ExceptionHandler): void
    - 作用：由框架适配器设置已构建的处理器实例
    - 参数：处理器实例
    - 返回：无
    - 示例路径：[示例：Laravel服务提供者设置实例:39-42](file://src/Adapters/Laravel/ServiceProvider.php#L39-L42)

- 异常处理器：ExceptionHandler
  - 构造函数(__construct(config: array, logger: ?LoggerInterface = null))
    - 作用：构造处理器，注入配置与可选日志接口
    - 参数：
      - config: 配置数组
      - logger: PSR日志接口实例（可选）
    - 返回：无
    - 示例路径：[示例：Laravel服务提供者构造:31-42](file://src/Adapters/Laravel/ServiceProvider.php#L31-L42)
  - setEnvironment(env: string): void
    - 作用：设置当前运行环境（如 production、local），影响是否发送通知
    - 参数：环境名称字符串
    - 返回：无
    - 示例路径：[示例：设置环境:42-45](file://src/Core/ExceptionHandler.php#L42-L45)
  - setChannel(channel: ChannelInterface): void
    - 作用：设置自定义通道（用于测试或扩展）
    - 参数：通道实例
    - 返回：无
    - 示例路径：[示例：设置自定义通道:53-56](file://src/Core/ExceptionHandler.php#L53-L56)
  - handle(e: Throwable, request = null): void
    - 作用：统一处理流程（启用校验 → 忽略规则 → 请求数据提取 → 频率限制 → 格式化 → 发送 → 日志）
    - 参数：
      - e: 异常对象
      - request: 请求对象或数组，可为null
    - 返回：无
    - 示例路径：[示例：处理流程:65-104](file://src/Core/ExceptionHandler.php#L65-L104)

- 通道接口：ChannelInterface
  - send(title: string, content: string): bool
    - 作用：发送通知
    - 参数：
      - title: 标题（字符串）
      - content: Markdown格式内容（字符串）
    - 返回：是否发送成功（布尔）
    - 实现：RobotChannel、WorkNoticeChannel
    - 示例路径：[示例：send方法实现:33-67](file://src/Channels/RobotChannel.php#L33-L67)

- 消息格式化：MessageFormatter
  - format(e: Throwable, requestData: array = [], framework: string = 'Unknown'): array
    - 作用：将异常信息格式化为包含标题与Markdown内容的消息
    - 参数：
      - e: 异常对象
      - requestData: 请求数据（数组）
      - framework: 框架标识（字符串）
    - 返回：包含title与content的数组
    - 示例路径：[示例：格式化输出:18-77](file://src/Core/MessageFormatter.php#L18-L77)

- 频率限制：RateLimiter
  - attempt(exceptionClass: string, route: string): bool
    - 作用：基于文件缓存的简单频率限制，判断是否允许发送
    - 参数：
      - exceptionClass: 异常类名
      - route: 请求路由
    - 返回：是否允许发送（布尔）
    - 示例路径：[示例：频率限制逻辑:38-58](file://src/Core/RateLimiter.php#L38-L58)

- 异常类
  - NotifierException（SDK基类，继承自RuntimeException）
    - 用途：作为SDK内部异常的基类，便于区分与捕获
    - 示例路径：[示例：基类定义:10-12](file://src/Exceptions/NotifierException.php#L10-L12)
  - ConfigurationException（继承自NotifierException）
    - 用途：配置错误时抛出
    - 示例路径：[示例：配置异常定义:8-10](file://src/Exceptions/ConfigurationException.php#L8-L10)

章节来源
- [DingExceptionNotifier.php:21-63](file://src/DingExceptionNotifier.php#L21-L63)
- [ExceptionHandler.php:29-104](file://src/Core/ExceptionHandler.php#L29-L104)
- [ChannelInterface.php:17](file://src/Channels/ChannelInterface.php#L17)
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)
- [RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)
- [NotifierException.php:10-12](file://src/Exceptions/NotifierException.php#L10-L12)
- [ConfigurationException.php:8-10](file://src/Exceptions/ConfigurationException.php#L8-L10)

## 架构总览
下图展示从异常捕获到通知发送的端到端流程，以及各组件之间的依赖关系。

```mermaid
sequenceDiagram
participant App as "应用"
participant Entry as "静态入口<br/>DingExceptionNotifier"
participant Handler as "异常处理器<br/>ExceptionHandler"
participant Formatter as "消息格式化<br/>MessageFormatter"
participant Limiter as "频率限制<br/>RateLimiter"
participant Channel as "通知通道<br/>ChannelInterface/实现"
participant Logger as "日志接口<br/>PSR LoggerInterface"
App->>Entry : 调用 capture(e, request)
Entry->>Handler : handle(e, request)
Handler->>Handler : isEnabled()/shouldIgnore()
Handler->>Handler : extractRequestData(request)
Handler->>Limiter : attempt(class, route)
Limiter-->>Handler : 允许/拒绝
alt 允许发送
Handler->>Formatter : format(e, requestData, env)
Formatter-->>Handler : {title, content}
Handler->>Channel : send(title, content)
Channel-->>Handler : 成功/失败
Handler->>Logger : 可选写入日志
else 被忽略或限流
Handler-->>App : 直接返回
end
```

图表来源
- [DingExceptionNotifier.php:33](file://src/DingExceptionNotifier.php#L33)
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)
- [RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)
- [ChannelInterface.php:17](file://src/Channels/ChannelInterface.php#L17)

## 详细组件分析

### 静态入口类 API
- 方法清单
  - init(config: array): void
  - capture(e: Throwable, request = null): void
  - getInstance(): ExceptionHandler
  - setInstance(handler: ExceptionHandler): void
- 参数与返回
  - 所有方法均为public静态方法，遵循单一职责：初始化、捕获、实例管理
- 使用示例
  - 无框架模式：先init，再在异常发生处调用capture
  - 框架模式：由适配器自动完成初始化与捕获

章节来源
- [DingExceptionNotifier.php:21-63](file://src/DingExceptionNotifier.php#L21-L63)

### 异常处理器 API
- 关键方法
  - setEnvironment(env: string): void
  - setChannel(channel: ChannelInterface): void
  - handle(e: Throwable, request = null): void
- 处理流程
  - 启用校验与环境过滤
  - 忽略规则（异常类白名单、HTTP状态码）
  - 请求数据提取（兼容多种请求对象）
  - 频率限制
  - 消息格式化
  - 通道发送
  - 可选日志写入
- 回调与扩展点
  - 支持自定义通道（setChannel）
  - 支持自定义日志接口（构造注入）

```mermaid
flowchart TD
Start(["进入 handle"]) --> Enabled["检查 enabled 与 environments"]
Enabled --> |否| End(["结束"])
Enabled --> |是| Ignore["检查 ignore_exceptions 与 ignore_http_codes"]
Ignore --> |忽略| End
Ignore --> |不忽略| Extract["extractRequestData(request)"]
Extract --> Route["获取 route"]
Route --> Limit["RateLimiter.attempt(class, route)"]
Limit --> |拒绝| End
Limit --> |允许| Format["MessageFormatter.format(...)"]
Format --> Send["resolveChannel().send(title, content)"]
Send --> Log["可选写入日志"]
Log --> End
```

图表来源
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
- [ExceptionHandler.php:111-148](file://src/Core/ExceptionHandler.php#L111-L148)
- [ExceptionHandler.php:183-234](file://src/Core/ExceptionHandler.php#L183-L234)
- [RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)

章节来源
- [ExceptionHandler.php:29-104](file://src/Core/ExceptionHandler.php#L29-L104)

### 通道接口与实现
- 接口规范
  - send(title: string, content: string): bool
- 实现对比
  - RobotChannel（群机器人）
    - 配置项：webhook、secret、at_mobiles、at_all
    - 特性：支持签名URL、@提醒拼接到内容末尾
    - 示例路径：[示例：群机器人发送:33-67](file://src/Channels/RobotChannel.php#L33-L67)
  - WorkNoticeChannel（工作通知）
    - 配置项：corp_id、app_key、app_secret、agent_id、userid_list
    - 特性：自动获取与缓存access_token、支持用户列表发送
    - 示例路径：[示例：工作通知发送:35-65](file://src/Channels/WorkNoticeChannel.php#L35-L65)

```mermaid
classDiagram
class ChannelInterface {
+send(title : string, content : string) bool
}
class RobotChannel {
-webhook : string
-secret : string
-atMobiles : array
-atAll : bool
+send(title : string, content : string) bool
-buildWebhookUrl() string
}
class WorkNoticeChannel {
-corpId : string
-appKey : string
-appSecret : string
-agentId : string
-userIdList : array
+send(title : string, content : string) bool
-getAccessToken() string
}
ChannelInterface <|.. RobotChannel
ChannelInterface <|.. WorkNoticeChannel
```

图表来源
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [RobotChannel.php:10-90](file://src/Channels/RobotChannel.php#L10-L90)
- [WorkNoticeChannel.php:10-106](file://src/Channels/WorkNoticeChannel.php#L10-L106)

章节来源
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [RobotChannel.php:18-90](file://src/Channels/RobotChannel.php#L18-L90)
- [WorkNoticeChannel.php:19-106](file://src/Channels/WorkNoticeChannel.php#L19-L106)

### 框架适配器 API
- Laravel
  - ServiceProvider.register(): 注册配置与单例，设置环境，注入静态入口
  - Middleware.handle(): 捕获异常并调用静态入口
  - 示例路径：[示例：服务提供者:30-42](file://src/Adapters/Laravel/ServiceProvider.php#L30-L42)，[示例：中间件:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)
- ThinkPHP
  - Middleware.handle(): 捕获异常并调用静态入口
  - 示例路径：[示例：中间件:23-31](file://src/Adapters/ThinkPHP/Middleware.php#L23-L31)
- Yii2
  - ErrorHandler.handleException(): 先发送通知，再调用父类处理
  - 示例路径：[示例：错误处理器:21-32](file://src/Adapters/Yii2/ErrorHandler.php#L21-L32)

章节来源
- [ServiceProvider.php:30-42](file://src/Adapters/Laravel/ServiceProvider.php#L30-L42)
- [Middleware.php（Laravel）:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)
- [Middleware.php（ThinkPHP）:23-31](file://src/Adapters/ThinkPHP/Middleware.php#L23-L31)
- [ErrorHandler.php（Yii2）:21-32](file://src/Adapters/Yii2/ErrorHandler.php#L21-L32)

## 依赖关系分析
- 运行时依赖
  - PHP >= 7.4
  - guzzlehttp/guzzle ^7.0（HTTP客户端）
  - psr/log ^1|^2|^3（日志接口）
- 自动加载
  - PSR-4：DingExceptionNotifier\ -> src/
- 框架集成
  - Laravel：通过ServiceProvider注册

```mermaid
graph LR
A["composer.json<br/>require"] --> B["guzzlehttp/guzzle"]
A --> C["psr/log"]
D["自动加载"] --> E["PSR-4: DingExceptionNotifier\\ -> src/"]
F["Laravel 集成"] --> G["ServiceProvider 注册"]
```

图表来源
- [composer.json:8-12](file://composer.json#L8-L12)
- [composer.json:16-25](file://composer.json#L16-L25)

章节来源
- [composer.json:8-12](file://composer.json#L8-L12)
- [composer.json:16-25](file://composer.json#L16-L25)

## 性能与稳定性考量
- 频率限制
  - 默认每5分钟最多3次，避免重复异常刷屏
  - 可通过配置禁用或调整
- 日志写入
  - 默认开启，可通过配置关闭
  - 发送失败不影响主流程，但会写入错误日志
- 通道可靠性
  - 通道发送失败会被吞掉并记录错误，保证业务不中断
- 缓存策略
  - 工作通知的access_token本地缓存，减少频繁请求
  - 频率限制使用文件缓存，注意临时目录权限

章节来源
- [ExceptionHandler.php:82-103](file://src/Core/ExceptionHandler.php#L82-L103)
- [RateLimiter.php:20-29](file://src/Core/RateLimiter.php#L20-L29)
- [WorkNoticeChannel.php:72-105](file://src/Channels/WorkNoticeChannel.php#L72-L105)

## 故障排查指南
- 未初始化异常
  - 现象：调用静态入口方法时报“尚未初始化”
  - 处理：确保先调用init或通过框架适配器完成初始化
  - 参考：[示例：未初始化抛错:47-49](file://src/DingExceptionNotifier.php#L47-L49)
- 通道不可用
  - 现象：send返回false或日志报错
  - 处理：检查webhook/secret或corp_id/app_key等配置；确认网络可达
  - 参考：[示例：send返回false:64-66](file://src/Channels/RobotChannel.php#L64-L66)
- 配置错误
  - 现象：抛出配置异常
  - 处理：核对通道名称与必需字段
  - 参考：[示例：配置异常抛出](file://src/Core/ExceptionHandler.php#L173)
- 频繁通知被抑制
  - 现象：短时间内多次相同异常未发送
  - 处理：调整频率限制配置或等待TTL到期
  - 参考：[示例：频率限制逻辑:38-58](file://src/Core/RateLimiter.php#L38-L58)

章节来源
- [DingExceptionNotifier.php:47-49](file://src/DingExceptionNotifier.php#L47-L49)
- [ExceptionHandler.php:173](file://src/Core/ExceptionHandler.php#L173)
- [RobotChannel.php:64-66](file://src/Channels/RobotChannel.php#L64-L66)
- [RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)

## 结论
本SDK以清晰的职责划分与可插拔设计实现了“异常捕获—消息格式化—通道发送”的完整链路。静态入口简化了使用方式，框架适配器降低了集成成本，通道接口与频率限制保障了稳定性与可扩展性。建议在生产环境中结合环境过滤、忽略规则与频率限制，合理配置通道参数，以获得最佳的告警效果与系统稳定性。

## 附录：配置与示例
- 默认配置项（来自配置文件）
  - enabled: 是否启用通知
  - environments: 生效环境列表
  - channel: 通道类型（robot/work_notice）
  - ignore_exceptions: 忽略的异常类列表
  - ignore_http_codes: 忽略的HTTP状态码
  - rate_limit.enabled/ttl_minutes/max_attempts: 频率限制
  - log_enabled/log_channel: 日志开关与通道
  - work_notice.*: 工作通知所需参数
  - robot.*: 群机器人所需参数
  - 示例路径：[示例：默认配置:3-46](file://config/ding-exception-notifier.php#L3-L46)

- 使用示例（路径）
  - 无框架初始化与捕获：[示例：静态入口:21-36](file://src/DingExceptionNotifier.php#L21-L36)
  - Laravel中间件捕获：[示例：中间件:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)
  - ThinkPHP中间件捕获：[示例：中间件:23-31](file://src/Adapters/ThinkPHP/Middleware.php#L23-L31)
  - Yii2错误处理器扩展：[示例：错误处理器:21-32](file://src/Adapters/Yii2/ErrorHandler.php#L21-L32)
  - 自定义通道与日志：[示例：设置通道:53-56](file://src/Core/ExceptionHandler.php#L53-L56)

章节来源
- [ding-exception-notifier.php:3-46](file://config/ding-exception-notifier.php#L3-L46)
- [DingExceptionNotifier.php:21-36](file://src/DingExceptionNotifier.php#L21-L36)
- [Middleware.php（Laravel）:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)
- [Middleware.php（ThinkPHP）:23-31](file://src/Adapters/ThinkPHP/Middleware.php#L23-L31)
- [ErrorHandler.php（Yii2）:21-32](file://src/Adapters/Yii2/ErrorHandler.php#L21-L32)
- [ExceptionHandler.php:53-56](file://src/Core/ExceptionHandler.php#L53-L56)