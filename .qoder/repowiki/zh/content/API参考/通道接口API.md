# 通道接口API

<cite>
**本文档引用的文件**
- [ChannelInterface.php](file://src/Channels/ChannelInterface.php)
- [RobotChannel.php](file://src/Channels/RobotChannel.php)
- [WorkNoticeChannel.php](file://src/Channels/WorkNoticeChannel.php)
- [ExceptionHandler.php](file://src/Core/ExceptionHandler.php)
- [MessageFormatter.php](file://src/Core/MessageFormatter.php)
- [DingExceptionNotifier.php](file://src/DingExceptionNotifier.php)
- [ding-exception-notifier.php](file://config/ding-exception-notifier.php)
- [ServiceProvider.php](file://src/Adapters/Laravel/ServiceProvider.php)
- [Middleware.php](file://src/Adapters/Laravel/Middleware.php)
- [composer.json](file://composer.json)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考虑](#性能考虑)
8. [故障排除指南](#故障排除指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件面向通知通道接口API，系统性阐述 ChannelInterface 接口的完整方法规范与实现约束，并对内置的 RobotChannel 和 WorkNoticeChannel 进行对比分析。文档还提供自定义通道实现的完整指南与最佳实践，帮助开发者在不同业务场景下选择合适的通道类型并扩展新的通知通道。

## 项目结构
该SDK采用分层设计：
- Channels 层：定义通知通道接口与具体实现（机器人通道、工作通知通道）
- Core 层：核心异常处理、消息格式化、限流等
- Adapters 层：框架适配器（Laravel、ThinkPHP、Yii2），负责集成与配置合并
- Config 层：默认配置文件
- Root：对外静态入口类，提供便捷初始化与捕获能力

```mermaid
graph TB
subgraph "通道层"
CI["ChannelInterface 接口"]
RC["RobotChannel 实现"]
WC["WorkNoticeChannel 实现"]
end
subgraph "核心层"
EH["ExceptionHandler 核心处理器"]
MF["MessageFormatter 消息格式化"]
RL["RateLimiter 限流器"]
end
subgraph "适配器层"
SP["Laravel ServiceProvider"]
MW["Laravel Middleware"]
end
subgraph "配置层"
CFG["ding-exception-notifier.php 默认配置"]
end
CI --> RC
CI --> WC
EH --> CI
EH --> MF
EH --> RL
SP --> EH
MW --> EH
CFG --> EH
```

图表来源
- [ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)
- [WorkNoticeChannel.php:1-107](file://src/Channels/WorkNoticeChannel.php#L1-L107)
- [ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)
- [MessageFormatter.php:1-95](file://src/Core/MessageFormatter.php#L1-L95)
- [ServiceProvider.php:1-58](file://src/Adapters/Laravel/ServiceProvider.php#L1-L58)
- [Middleware.php:1-33](file://src/Adapters/Laravel/Middleware.php#L1-L33)
- [ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)

章节来源
- [composer.json:1-27](file://composer.json#L1-L27)

## 核心组件
本节聚焦 ChannelInterface 接口及其两个内置实现，明确方法规范、参数要求、返回值约定与实现约束。

- ChannelInterface 接口
  - 方法：send(string $title, string $content): bool
  - 参数要求：
    - $title：字符串，作为 Markdown 消息标题
    - $content：字符串，作为 Markdown 格式的正文内容
  - 返回值约定：bool，true 表示发送成功；false 表示发送失败
  - 实现约束：
    - 必须实现 send() 方法
    - 对网络请求进行异常捕获，确保失败时返回 false
    - 不应抛出未处理异常影响上层流程
    - 应遵循钉钉 API 的消息格式要求（Markdown 类型）

- RobotChannel（钉钉群机器人通道）
  - 关键配置项：
    - webhook：机器人 Webhook 地址
    - secret：机器人安全密钥（可选，用于签名）
    - at_mobiles：@ 手机号列表（可选）
    - at_all：是否 @ 全体成员（可选）
  - send() 行为：
    - 构建带签名的 webhook URL（若存在 secret）
    - 将 at_mobiles 追加到 Markdown 正文末尾
    - 发送 Markdown 消息，返回 errcode 为 0 时表示成功
  - 错误处理：捕获异常并返回 false

- WorkNoticeChannel（钉钉工作通知通道）
  - 关键配置项：
    - corp_id：企业 ID
    - app_key：应用 Key
    - app_secret：应用 Secret
    - agent_id：应用 Agent ID
    - userid_list：接收用户 ID 列表
  - send() 行为：
    - 获取 access_token（本地缓存，过期时间提前 60 秒）
    - 调用工作通知接口发送 Markdown 消息
    - 返回 errcode 为 0 时表示成功
  - 错误处理：捕获异常并返回 false

章节来源
- [ChannelInterface.php:1-19](file://src/Channels/ChannelInterface.php#L1-L19)
- [RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)
- [WorkNoticeChannel.php:1-107](file://src/Channels/WorkNoticeChannel.php#L1-L107)

## 架构总览
下图展示异常通知从触发到通道发送的整体流程，以及通道接口与核心处理器的关系。

```mermaid
sequenceDiagram
participant App as "应用"
participant EH as "ExceptionHandler"
participant MF as "MessageFormatter"
participant CH as "ChannelInterface 实现"
participant DD as "钉钉接口"
App->>EH : "handle(e, request)"
EH->>EH : "isEnabled()/shouldIgnore()"
EH->>MF : "format(e, requestData, env)"
MF-->>EH : "返回标题与Markdown内容"
EH->>CH : "send(title, content)"
CH->>DD : "POST 消息"
DD-->>CH : "返回响应"
CH-->>EH : "bool 成功/失败"
EH-->>App : "完成处理失败不影响主流程"
```

图表来源
- [ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
- [MessageFormatter.php:18-77](file://src/Core/MessageFormatter.php#L18-L77)
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)

## 详细组件分析

### ChannelInterface 接口规范
- 方法签名与语义
  - send(string $title, string $content): bool
  - 输入：标题与 Markdown 内容
  - 输出：布尔值表示发送结果
- 设计原则
  - 简单统一：所有通道实现遵循同一接口，便于替换与扩展
  - 容错稳健：内部捕获异常并返回 false，避免影响上层流程
  - 明确契约：返回值约定清晰，便于上层逻辑判断
- 扩展机制
  - 通过 setChannel() 注入自定义实现
  - 通过 resolveChannel() 支持按配置选择通道类型

章节来源
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [ExceptionHandler.php:47-56](file://src/Core/ExceptionHandler.php#L47-L56)
- [ExceptionHandler.php:156-174](file://src/Core/ExceptionHandler.php#L156-L174)

### RobotChannel 实现分析
- 关键特性
  - 支持签名 URL（secret 存在时自动添加 timestamp 与 sign 参数）
  - 支持 @ 手机号与 @ 全体成员
  - 使用 Guzzle HTTP 客户端发送请求
- 数据流
  - 构建 URL -> 追加 @ 文本 -> 发送 JSON -> 解析响应 -> 判断 errcode
- 性能与可靠性
  - 超时配置：连接超时 5 秒，请求超时 10 秒
  - 异常捕获：任何异常导致发送失败返回 false

```mermaid
flowchart TD
Start(["进入 send()"]) --> BuildURL["构建带签名的 webhook URL"]
BuildURL --> AppendAt["根据 at_mobiles 追加 @ 文本"]
AppendAt --> PostReq["发送 POST 请求Markdown"]
PostReq --> ParseResp["解析响应 JSON"]
ParseResp --> CheckErr{"errcode == 0 ?"}
CheckErr --> |是| ReturnTrue["返回 true"]
CheckErr --> |否| ReturnFalse["返回 false"]
PostReq --> CatchEx["捕获异常"]
CatchEx --> ReturnFalse
```

图表来源
- [RobotChannel.php:33-67](file://src/Channels/RobotChannel.php#L33-L67)
- [RobotChannel.php:72-89](file://src/Channels/RobotChannel.php#L72-L89)

章节来源
- [RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)

### WorkNoticeChannel 实现分析
- 关键特性
  - 自动获取与缓存 access_token（本地文件缓存，过期时间提前 60 秒）
  - 调用工作通知异步发送接口
  - 使用 Guzzle HTTP 客户端发送请求
- 数据流
  - 获取 access_token -> 组装请求 -> 发送 POST -> 解析响应 -> 判断 errcode
- 性能与可靠性
  - 超时配置：连接超时 5 秒，请求超时 10 秒
  - 缓存策略：减少频繁获取 token 的开销
  - 异常捕获：任何异常导致发送失败返回 false

```mermaid
flowchart TD
Start(["进入 send()"]) --> GetToken["获取 access_token含缓存"]
GetToken --> TokenOK{"token 是否有效？"}
TokenOK --> |否| ReturnFalse["返回 false"]
TokenOK --> |是| BuildReq["组装工作通知请求"]
BuildReq --> PostReq["发送 POST 请求Markdown"]
PostReq --> ParseResp["解析响应 JSON"]
ParseResp --> CheckErr{"errcode == 0 ?"}
CheckErr --> |是| ReturnTrue["返回 true"]
CheckErr --> |否| ReturnFalse
PostReq --> CatchEx["捕获异常"]
CatchEx --> ReturnFalse
```

图表来源
- [WorkNoticeChannel.php:35-65](file://src/Channels/WorkNoticeChannel.php#L35-L65)
- [WorkNoticeChannel.php:70-105](file://src/Channels/WorkNoticeChannel.php#L70-L105)

章节来源
- [WorkNoticeChannel.php:1-107](file://src/Channels/WorkNoticeChannel.php#L1-L107)

### 通道实现对比与使用场景
- 相同点
  - 均实现 ChannelInterface.send()
  - 均以 Markdown 格式发送消息
  - 均对网络异常进行捕获并返回 false
- 差异点
  - 认证方式：RobotChannel 使用 webhook+secret 签名；WorkNoticeChannel 使用 corp/app 凭据获取 access_token
  - 接收范围：RobotChannel 面向群组；WorkNoticeChannel 面向指定用户列表
  - @ 能力：RobotChannel 支持 @ 手机号与 @ 全体；WorkNoticeChannel 通过 userid_list 指定接收人
  - 缓存策略：WorkNoticeChannel 缓存 access_token；RobotChannel 无此机制
- 使用场景建议
  - RobotChannel：适合团队群内通知、临时告警推送
  - WorkNoticeChannel：适合面向特定用户或部门的正式通知、生产级告警

章节来源
- [RobotChannel.php:1-91](file://src/Channels/RobotChannel.php#L1-L91)
- [WorkNoticeChannel.php:1-107](file://src/Channels/WorkNoticeChannel.php#L1-L107)

### 自定义通道实现指南
- 实现步骤
  1. 创建类并实现 ChannelInterface
  2. 在构造函数中读取所需配置（如 API 地址、凭据、目标标识等）
  3. 实现 send() 方法：
     - 校验输入参数（标题与内容）
     - 调用目标平台 API 发送消息（建议使用 HTTP 客户端）
     - 捕获异常并返回 false
     - 成功时返回 true
  4. 在核心处理器中注入自定义通道（通过 setChannel()）
- 最佳实践
  - 统一错误处理：所有异常转换为 false，避免影响主流程
  - 超时控制：合理设置连接与请求超时
  - 幂等与重试：根据平台能力决定是否引入重试策略
  - 日志记录：可在失败时记录必要上下文（由上层处理器统一处理）
- 示例参考路径
  - 接口实现参考：[ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
  - 机器人通道实现参考：[RobotChannel.php:10-67](file://src/Channels/RobotChannel.php#L10-L67)
  - 工作通知通道实现参考：[WorkNoticeChannel.php:10-65](file://src/Channels/WorkNoticeChannel.php#L10-L65)

章节来源
- [ChannelInterface.php:8-18](file://src/Channels/ChannelInterface.php#L8-L18)
- [ExceptionHandler.php:47-56](file://src/Core/ExceptionHandler.php#L47-L56)
- [RobotChannel.php:10-67](file://src/Channels/RobotChannel.php#L10-L67)
- [WorkNoticeChannel.php:10-65](file://src/Channels/WorkNoticeChannel.php#L10-L65)

## 依赖关系分析
- 外部依赖
  - guzzlehttp/guzzle：HTTP 客户端
  - psr/log：日志接口
- 内部依赖
  - Channels 依赖 Core 的异常处理与消息格式化
  - Adapters 依赖 Core 与 Channels，负责配置合并与框架集成
  - DingExceptionNotifier 静态入口依赖 Core 的异常处理器

```mermaid
graph LR
CI["ChannelInterface"] --> RC["RobotChannel"]
CI --> WC["WorkNoticeChannel"]
EH["ExceptionHandler"] --> CI
EH --> MF["MessageFormatter"]
SP["Laravel ServiceProvider"] --> EH
MW["Laravel Middleware"] --> EH
CFG["ding-exception-notifier.php"] --> EH
```

图表来源
- [ExceptionHandler.php:1-260](file://src/Core/ExceptionHandler.php#L1-L260)
- [MessageFormatter.php:1-95](file://src/Core/MessageFormatter.php#L1-L95)
- [ServiceProvider.php:1-58](file://src/Adapters/Laravel/ServiceProvider.php#L1-L58)
- [Middleware.php:1-33](file://src/Adapters/Laravel/Middleware.php#L1-L33)
- [ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)

章节来源
- [composer.json:8-11](file://composer.json#L8-L11)

## 性能考虑
- 网络超时
  - 通道实现均使用 5 秒连接超时与 10 秒请求超时，避免阻塞主流程
- 缓存策略
  - WorkNoticeChannel 缓存 access_token，减少重复获取开销
- 限流控制
  - 核心处理器内置 RateLimiter，支持按异常类型与路由维度限流
- 错误降级
  - 通道发送失败不影响主流程，核心处理器会记录日志并继续执行

章节来源
- [RobotChannel.php:24-27](file://src/Channels/RobotChannel.php#L24-L27)
- [WorkNoticeChannel.php:26-29](file://src/Channels/WorkNoticeChannel.php#L26-L29)
- [ExceptionHandler.php:32-34](file://src/Core/ExceptionHandler.php#L32-L34)
- [ExceptionHandler.php:81-84](file://src/Core/ExceptionHandler.php#L81-L84)

## 故障排除指南
- 常见问题与排查
  - 通道未生效：确认配置文件中的 enabled/environments/channel 字段
  - 机器人通道发送失败：检查 webhook 与 secret 是否正确，确认签名参数拼接
  - 工作通知通道发送失败：检查 corp_id/app_key/app_secret/agent_id/userid_list 是否齐全
  - 频繁重复告警：调整 rate_limit 配置或在 ignore_exceptions 中加入特定异常类型
  - 日志记录：开启 log_enabled 后，可在日志中查看异常详情与请求上下文
- 关键定位点
  - 配置文件：[ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)
  - 核心处理流程：[ExceptionHandler.php:65-104](file://src/Core/ExceptionHandler.php#L65-L104)
  - 通道实现细节：[RobotChannel.php:33-67](file://src/Channels/RobotChannel.php#L33-L67)、[WorkNoticeChannel.php:35-65](file://src/Channels/WorkNoticeChannel.php#L35-L65)

章节来源
- [ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)
- [ExceptionHandler.php:107-148](file://src/Core/ExceptionHandler.php#L107-L148)
- [ExceptionHandler.php:243-258](file://src/Core/ExceptionHandler.php#L243-L258)
- [RobotChannel.php:33-67](file://src/Channels/RobotChannel.php#L33-L67)
- [WorkNoticeChannel.php:35-65](file://src/Channels/WorkNoticeChannel.php#L35-L65)

## 结论
ChannelInterface 为通知通道提供了统一且简洁的契约，使开发者能够在不改变上层逻辑的前提下灵活切换或扩展通知通道。内置的 RobotChannel 与 WorkNoticeChannel 分别覆盖了群组通知与定向通知两大场景，具备完善的错误处理与性能优化。通过 setChannel() 与 resolveChannel()，系统实现了良好的扩展性与可维护性。建议在生产环境中结合限流与缓存策略，确保通知系统的稳定与高效。

## 附录
- 配置项速览（来自默认配置文件）
  - enabled/environments/channel：开关、环境与通道类型
  - ignore_exceptions/ignore_http_codes：忽略规则
  - rate_limit：限流配置
  - log_enabled/log_channel：日志开关与通道
  - work_notice：企业 ID、应用凭据、Agent ID、用户列表
  - robot：Webhook、安全密钥、@ 手机号与 @ 全体
- 框架集成要点（Laravel）
  - 服务提供者合并配置并注册单例
  - 中间件自动捕获异常并发送通知

章节来源
- [ding-exception-notifier.php:1-47](file://config/ding-exception-notifier.php#L1-L47)
- [ServiceProvider.php:22-42](file://src/Adapters/Laravel/ServiceProvider.php#L22-L42)
- [Middleware.php:23-31](file://src/Adapters/Laravel/Middleware.php#L23-L31)