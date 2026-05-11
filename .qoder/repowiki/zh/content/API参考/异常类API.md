# 异常类API

<cite>
**本文引用的文件**
- [src/Exceptions/NotifierException.php](file://src/Exceptions/NotifierException.php)
- [src/Exceptions/ConfigurationException.php](file://src/Exceptions/ConfigurationException.php)
- [src/Core/ExceptionHandler.php](file://src/Core/ExceptionHandler.php)
- [src/DingExceptionNotifier.php](file://src/DingExceptionNotifier.php)
- [config/ding-exception-notifier.php](file://config/ding-exception-notifier.php)
- [src/Adapters/Laravel/Middleware.php](file://src/Adapters/Laravel/Middleware.php)
- [src/Adapters/ThinkPHP/Middleware.php](file://src/Adapters/ThinkPHP/Middleware.php)
- [src/Adapters/Yii2/ErrorHandler.php](file://src/Adapters/Yii2/ErrorHandler.php)
- [src/Core/MessageFormatter.php](file://src/Core/MessageFormatter.php)
- [src/Core/RateLimiter.php](file://src/Core/RateLimiter.php)
- [src/Channels/ChannelInterface.php](file://src/Channels/ChannelInterface.php)
- [src/Channels/RobotChannel.php](file://src/Channels/RobotChannel.php)
- [composer.json](file://composer.json)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件面向开发者与运维人员，系统化梳理本SDK中自定义异常类的API设计与使用规范，重点覆盖：
- 自定义异常类的用途、继承关系与构造特性
- ConfigurationException 配置异常类的触发条件与错误信息格式
- NotifierException 通用通知异常类的应用方式
- 异常捕获与处理的最佳实践，涵盖在不同框架（Laravel、ThinkPHP、Yii2）中的集成要点
- 配置项与通知通道的联动关系，帮助读者在生产环境中安全、稳定地启用异常通知

## 项目结构
围绕异常类与异常通知能力，项目采用分层组织：
- Exceptions 层：定义异常基类与具体异常类型
- Core 层：核心异常处理器、消息格式化器、频率限制器
- Channels 层：通知通道接口与实现（机器人通道）
- Adapters 层：各框架的适配器（中间件/错误处理器）
- 配置文件：集中管理通知开关、通道选择、频率限制、忽略规则等

```mermaid
graph TB
subgraph "异常类"
NE["NotifierException<br/>通用通知异常基类"]
CE["ConfigurationException<br/>配置相关异常"]
NE --> CE
end
subgraph "核心处理"
EH["ExceptionHandler<br/>异常处理器"]
MF["MessageFormatter<br/>消息格式化"]
RL["RateLimiter<br/>频率限制器"]
end
subgraph "通知通道"
CI["ChannelInterface<br/>通道接口"]
RC["RobotChannel<br/>群机器人通道"]
CI --> RC
end
subgraph "框架适配"
LM["Laravel 中间件"]
TM["ThinkPHP 中间件"]
YM["Yii2 ErrorHandler"]
end
NE --> EH
CE --> EH
EH --> MF
EH --> RL
EH --> CI
EH --> RC
LM --> EH
TM --> EH
YM --> EH
```

图表来源
- [src/Exceptions/NotifierException.php:1-13](file://src/Exceptions/NotifierException.php#L1-L13)
- [src/Exceptions/ConfigurationException.php:1-11](file://src/Exceptions/ConfigurationException.php#L1-L11)
- [src/Core/ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)
- [src/Core/MessageFormatter.php:1-95](file://src/Core/MessageFormatter.php#L1-L95)
- [src/Core/RateLimiter.php:1-99](file://src/Core/RateLimiter.php#L1-L99)
- [src/Channels/ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [src/Channels/RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)
- [src/Adapters/Laravel/Middleware.php:1-33](file://src/Adapters/Laravel/Middleware.php#L1-L33)
- [src/Adapters/ThinkPHP/Middleware.php:1-33](file://src/Adapters/ThinkPHP/Middleware.php#L1-L33)
- [src/Adapters/Yii2/ErrorHandler.php:1-34](file://src/Adapters/Yii2/ErrorHandler.php#L1-L34)

章节来源
- [composer.json:16-25](file://composer.json#L16-L25)

## 核心组件
本节聚焦异常类API，明确其职责、构造与使用场景。

- NotifierException（通用通知异常基类）
  - 作用：作为SDK内部异常体系的根异常类，统一继承自运行时异常，便于上层统一捕获与处理。
  - 继承关系：继承自运行时异常，便于与框架异常体系兼容。
  - 使用场景：当业务逻辑需要抛出自定义异常但又希望被异常通知系统识别时，可直接继承该基类；或在配置错误等场景抛出更具体的异常类型。
  - 构造函数：无显式构造函数参数，遵循运行时异常的通用构造语义（类名、错误码、上一个异常）。

- ConfigurationException（配置相关异常）
  - 作用：当异常处理器在解析通知通道或执行其他配置相关的操作时发现配置无效或不支持，会抛出此异常。
  - 继承关系：继承自 NotifierException，属于通知异常体系的子类。
  - 触发条件：当配置的通道类型不在支持列表内时（例如配置了未知通道名），或通道初始化所需的必要配置缺失时。
  - 错误信息格式：异常消息由异常处理器在解析通道时构建，通常包含“不支持的通知通道”等提示文本，便于定位配置问题。
  - 使用场景：在配置阶段或运行期通道解析阶段，当配置不符合预期时，向上抛出以阻止后续流程并提示配置错误。

章节来源
- [src/Exceptions/NotifierException.php:1-13](file://src/Exceptions/NotifierException.php#L1-L13)
- [src/Exceptions/ConfigurationException.php:1-11](file://src/Exceptions/ConfigurationException.php#L1-L11)
- [src/Core/ExceptionHandler.php:150-174](file://src/Core/ExceptionHandler.php#L150-L174)

## 架构总览
异常通知的整体处理流程如下：
- 应用层捕获异常或通过适配器自动捕获
- 异常处理器根据配置决定是否启用通知、是否忽略该异常、是否超过频率限制
- 格式化器将异常与请求上下文转换为Markdown消息
- 通道实现负责发送到钉钉（工作通知或群机器人）
- 可选写入日志，确保异常信息可追溯

```mermaid
sequenceDiagram
participant App as "应用/框架"
participant EH as "ExceptionHandler"
participant MF as "MessageFormatter"
participant CH as "ChannelInterface"
participant RC as "RobotChannel"
participant Log as "LoggerInterface"
App->>EH : "handle(Throwable, request)"
EH->>EH : "isEnabled()/shouldIgnore()"
EH->>EH : "rateLimiter.attempt()"
EH->>MF : "format(e, requestData, env)"
MF-->>EH : "title, content(Markdown)"
EH->>CH : "resolveChannel()"
CH-->>EH : "Channel 实例"
EH->>RC : "send(title, content)"
RC-->>EH : "发送结果"
EH->>Log : "writeLog()可选"
EH-->>App : "完成"
```

图表来源
- [src/Core/ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
- [src/Core/MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)
- [src/Channels/ChannelInterface.php:10-17](file://src/Channels/ChannelInterface.php#L10-L17)
- [src/Channels/RobotChannel.php:33-67](file://src/Channels/RobotChannel.php#L33-L67)
- [src/Core/ExceptionHandler.php:243-258](file://src/Core/ExceptionHandler.php#L243-L258)

## 详细组件分析

### NotifierException 与 ConfigurationException 类图
```mermaid
classDiagram
class RuntimeException {
+__construct(message, code, previous)
}
class NotifierException {
+继承自 RuntimeException
}
class ConfigurationException {
+继承自 NotifierException
}
RuntimeException <|-- NotifierException
NotifierException <|-- ConfigurationException
```

图表来源
- [src/Exceptions/NotifierException.php:10](file://src/Exceptions/NotifierException.php#L10)
- [src/Exceptions/ConfigurationException.php:8](file://src/Exceptions/ConfigurationException.php#L8)

章节来源
- [src/Exceptions/NotifierException.php:1-13](file://src/Exceptions/NotifierException.php#L1-L13)
- [src/Exceptions/ConfigurationException.php:1-11](file://src/Exceptions/ConfigurationException.php#L1-L11)

### ConfigurationException 触发流程与错误信息
- 触发点：异常处理器在解析通知通道时，若通道类型不在支持列表内，则抛出配置异常。
- 错误信息格式：异常消息由异常处理器在通道解析处拼接，通常包含“不支持的通知通道”等提示，便于快速定位配置问题。
- 影响范围：抛出后，异常处理器会终止后续通知流程，并可选地写入日志以便排查。

```mermaid
flowchart TD
Start(["进入 resolveChannel"]) --> CheckManual["是否已手动设置通道?"]
CheckManual --> |是| ReturnManual["返回手动通道实例"]
CheckManual --> |否| ReadConfig["读取配置 channel"]
ReadConfig --> TypeCheck{"通道类型是否为 'work_notice' 或 'robot'?"}
TypeCheck --> |是| NewChannel["创建对应通道实例"]
TypeCheck --> |否| ThrowCE["抛出 ConfigurationException"]
NewChannel --> End(["返回通道"])
ThrowCE --> End
```

图表来源
- [src/Core/ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)

章节来源
- [src/Core/ExceptionHandler.php:150-174](file://src/Core/ExceptionHandler.php#L150-L174)

### 异常捕获与处理最佳实践

- 通用原则
  - 在应用层或框架适配器中捕获 Throwable，调用异常通知SDK进行上报，随后继续抛出，保证框架的异常处理链路不受影响。
  - 在无框架模式下，需先初始化异常处理器，再调用捕获方法。
  - 合理配置忽略列表与频率限制，避免噪音与资源浪费。

- Laravel 集成
  - 使用全局中间件捕获请求处理过程中的异常，调用 SDK 进行通知，然后继续抛出异常交由框架处理。
  - 适配器会在异常被捕获后立即上报，不影响框架的响应输出。

- ThinkPHP 集成
  - 与 Laravel 类似，通过中间件捕获异常并上报，保持异常链路的完整性。

- Yii2 集成
  - 扩展框架的错误处理器，在父类处理前先发送钉钉通知，确保异常上报与框架错误页面渲染分离。

- 无框架模式
  - 手动初始化异常处理器，传入完整配置，随后在全局异常捕获处调用捕获方法。

章节来源
- [src/Adapters/Laravel/Middleware.php:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)
- [src/Adapters/ThinkPHP/Middleware.php:23-31](file://src/Adapters/ThinkPHP/Middleware.php#L23-L31)
- [src/Adapters/Yii2/ErrorHandler.php:21-32](file://src/Adapters/Yii2/ErrorHandler.php#L21-L32)
- [src/DingExceptionNotifier.php:21-36](file://src/DingExceptionNotifier.php#L21-L36)

### 通知通道与配置联动
- 通道接口：定义统一的发送方法，便于扩展新的通知通道。
- 机器人通道：基于钉钉群机器人Webhook发送Markdown消息，支持签名、@提醒等。
- 配置文件：集中管理开关、生效环境、通道类型、忽略列表、频率限制、日志开关等。

```mermaid
erDiagram
CONFIG {
bool enabled
array environments
string channel
array ignore_exceptions
array ignore_http_codes
object rate_limit
bool log_enabled
object work_notice
object robot
}
CHANNEL_INTERFACE {
+send(title, content) bool
}
ROBOT_CHANNEL {
+webhook
+secret
+at_mobiles
+at_all
}
CONFIG ||--o{ CHANNEL_INTERFACE : "选择"
CHANNEL_INTERFACE ||--|| ROBOT_CHANNEL : "实现"
```

图表来源
- [config/ding-exception-notifier.php:3-46](file://config/ding-exception-notifier.php#L3-L46)
- [src/Channels/ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [src/Channels/RobotChannel.php:10-28](file://src/Channels/RobotChannel.php#L10-L28)

章节来源
- [config/ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)
- [src/Channels/ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [src/Channels/RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)

## 依赖关系分析
- 异常类依赖关系清晰：NotifierException 为基类，ConfigurationException 继承自基类。
- 异常处理器依赖通道接口与通道实现，通过配置解析通道类型，从而解耦不同通知渠道。
- 消息格式化器与频率限制器分别负责消息结构化与流量控制，提升通知质量与稳定性。
- 框架适配器通过统一的捕获入口对接异常处理器，降低接入成本。

```mermaid
graph LR
NE["NotifierException"] --> CE["ConfigurationException"]
EH["ExceptionHandler"] --> NE
EH --> CI["ChannelInterface"]
EH --> MF["MessageFormatter"]
EH --> RL["RateLimiter"]
CI --> RC["RobotChannel"]
```

图表来源
- [src/Exceptions/NotifierException.php:10](file://src/Exceptions/NotifierException.php#L10)
- [src/Exceptions/ConfigurationException.php:8](file://src/Exceptions/ConfigurationException.php#L8)
- [src/Core/ExceptionHandler.php:5-9](file://src/Core/ExceptionHandler.php#L5-L9)
- [src/Channels/ChannelInterface.php:8](file://src/Channels/ChannelInterface.php#L8)
- [src/Core/MessageFormatter.php:8](file://src/Core/MessageFormatter.php#L8)
- [src/Core/RateLimiter.php:8](file://src/Core/RateLimiter.php#L8)
- [src/Channels/RobotChannel.php:10](file://src/Channels/RobotChannel.php#L10)

章节来源
- [src/Core/ExceptionHandler.php:1-34](file://src/Core/ExceptionHandler.php#L1-L34)
- [src/Core/MessageFormatter.php:1-18](file://src/Core/MessageFormatter.php#L1-L18)
- [src/Core/RateLimiter.php:1-29](file://src/Core/RateLimiter.php#L1-L29)
- [src/Channels/ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [src/Channels/RobotChannel.php:1-28](file://src/Channels/RobotChannel.php#L1-L28)

## 性能考量
- 频率限制：默认开启，按异常类+路由维度统计，支持TTL与最大次数配置，避免重复异常导致的风暴。
- 日志写入：可选开启，建议在高并发场景下谨慎使用，避免阻塞异常处理流程。
- 通道发送：网络请求超时与重试策略由通道实现负责，异常处理器在发送失败时仅记录日志，不影响主流程。
- 消息格式化：仅在满足通知条件后执行，减少不必要的字符串拼接与JSON序列化开销。

章节来源
- [src/Core/RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)
- [src/Core/ExceptionHandler.php:101-103](file://src/Core/ExceptionHandler.php#L101-L103)
- [src/Core/ExceptionHandler.php:90-98](file://src/Core/ExceptionHandler.php#L90-L98)
- [src/Core/MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)

## 故障排查指南
- 未初始化异常
  - 现象：调用捕获方法时报“尚未初始化”的运行时异常。
  - 原因：在无框架模式下未先调用初始化方法。
  - 处理：先调用初始化方法传入完整配置，再调用捕获方法。

- 通道解析失败
  - 现象：抛出配置异常，提示“不支持的通知通道”。
  - 原因：配置的通道类型不在支持列表内。
  - 处理：检查配置文件中的通道类型，确保为受支持的值。

- 通知发送失败
  - 现象：异常处理器捕获到通道发送异常，但不会中断主流程。
  - 原因：网络问题、Webhook地址或密钥错误、@提醒配置不当等。
  - 处理：查看日志记录，确认通道配置与网络连通性；必要时关闭日志或调整日志级别。

- 频繁通知被抑制
  - 现象：异常出现多次但未持续收到通知。
  - 原因：频率限制达到上限。
  - 处理：调整频率限制配置或等待TTL过期；或在开发环境临时关闭频率限制。

章节来源
- [src/DingExceptionNotifier.php:45-52](file://src/DingExceptionNotifier.php#L45-L52)
- [src/Core/ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)
- [src/Core/ExceptionHandler.php:93-98](file://src/Core/ExceptionHandler.php#L93-L98)
- [src/Core/RateLimiter.php:38-58](file://src/Core/RateLimiter.php#L38-L58)

## 结论
本SDK通过简洁的异常类体系与可插拔的通知通道，提供了跨框架的异常监控能力。NotifierException 作为基类，ConfigurationExceotion 用于明确的配置错误场景，配合异常处理器、消息格式化器与频率限制器，能够在保障系统稳定性的同时，及时向钉钉推送关键异常信息。建议在生产环境中合理配置忽略规则与频率限制，并结合框架适配器实现自动化捕获与上报。

## 附录

### 配置项速查
- 开关与环境
  - enabled：是否启用异常通知
  - environments：生效的环境列表
- 通道与忽略
  - channel：通知通道类型（work_notice 或 robot）
  - ignore_exceptions：忽略的异常类列表
  - ignore_http_codes：忽略的HTTP状态码列表
- 频率限制
  - rate_limit.enabled：是否启用频率限制
  - rate_limit.ttl_minutes：TTL（分钟）
  - rate_limit.max_attempts：最大尝试次数
- 日志
  - log_enabled：是否写入日志
  - log_channel：日志通道（可选）

章节来源
- [config/ding-exception-notifier.php:3-46](file://config/ding-exception-notifier.php#L3-L46)