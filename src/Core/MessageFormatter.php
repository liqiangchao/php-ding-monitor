<?php

namespace PhpDingMonitor\Core;

/**
 * 将异常信息格式化为钉钉Markdown消息
 */
class MessageFormatter
{
    /**
     * 格式化异常信息为Markdown消息
     *
     * @param \Throwable $e 异常对象
     * @param array $requestData 请求数据
     * @param string $framework 框架标识
     * @return array ['title' => '异常标题', 'content' => 'markdown内容']
     */
    public static function format(\Throwable $e, array $requestData = [], string $framework = 'Unknown'): array
    {
        $class = get_class($e);
        $code = $e->getCode();
        $message = $e->getMessage();
        $file = $e->getFile();
        $line = $e->getLine();
        $time = date('Y-m-d H:i:s');

        $stackTrace = self::getStackTraceSummary($e, 5);

        // 判断是否为定时任务/命令场景
        $isTask = !empty($requestData['is_task']);

        if ($isTask) {
            return self::formatTaskMessage($class, $code, $message, $file, $line, $time, $stackTrace, $requestData, $framework);
        }

        return self::formatHttpMessage($class, $code, $message, $file, $line, $time, $stackTrace, $requestData, $framework);
    }

    /**
     * 格式化HTTP接口异常消息
     */
    private static function formatHttpMessage(string $class, $code, string $message, string $file, int $line, string $time, string $stackTrace, array $requestData, string $framework): array
    {
        $method = $requestData['method'] ?? 'N/A';
        $url = $requestData['url'] ?? 'N/A';
        $params = empty($requestData['params']) ? 'N/A' : json_encode($requestData['params'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $title = '⚠️ 接口异常告警';

        $content = <<<MARKDOWN
## ⚠️ 接口异常告警

---

**异常类名:** `{$class}`

**异常代码:** `{$code}`

**错误信息:** {$message}

**文件位置:** `{$file}:{$line}`

---

**请求方式:** `{$method}`

**请求URL:** {$url}

**请求参数摘要:**
```json
{$params}
```

---

**堆栈摘要:**
```
{$stackTrace}
```

---

**发生时间:** {$time}

**运行环境/框架:** {$framework}
MARKDOWN;

        return [
            'title' => $title,
            'content' => $content,
        ];
    }

    /**
     * 格式化定时任务/命令异常消息
     */
    private static function formatTaskMessage(string $class, $code, string $message, string $file, int $line, string $time, string $stackTrace, array $requestData, string $framework): array
    {
        $taskType = $requestData['task_type'] ?? 'command';
        $taskName = $requestData['task_name'] ?? 'N/A';
        $startTime = $requestData['start_time'] ?? 'N/A';
        $arguments = empty($requestData['params']) ? 'N/A' : json_encode($requestData['params'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $extra = empty($requestData['extra']) ? '' : json_encode($requestData['extra'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $typeLabels = [
            'schedule' => '定时任务',
            'command' => '控制台命令',
            'queue' => '队列任务',
            'custom' => '自定义任务',
        ];
        $typeLabel = $typeLabels[$taskType] ?? '任务';
        $title = "⚠️ {$typeLabel}异常告警";

        $content = <<<MARKDOWN
## ⚠️ {$typeLabel}异常告警

---

**异常类名:** `{$class}`

**异常代码:** `{$code}`

**错误信息:** {$message}

**文件位置:** `{$file}:{$line}`

---

**任务类型:** `{$typeLabel}`

**任务名称:** `{$taskName}`

**任务参数:**
```json
{$arguments}
```

**任务开始时间:** {$startTime}

MARKDOWN;

        if (!empty($extra)) {
            $content .= <<<MARKDOWN

**附加信息:**
```json
{$extra}
```

MARKDOWN;
        }

        $content .= <<<MARKDOWN
---

**堆栈摘要:**
```
{$stackTrace}
```

---

**异常发生时间:** {$time}

**运行环境/框架:** {$framework}
MARKDOWN;

        return [
            'title' => $title,
            'content' => $content,
        ];
    }

    /**
     * 获取堆栈摘要（前N行）
     *
     * @param \Throwable $e 异常对象
     * @param int $lines 取前几行
     * @return string
     */
    private static function getStackTraceSummary(\Throwable $e, int $lines = 5): string
    {
        $trace = $e->getTraceAsString();
        $traceLines = explode("\n", $trace);
        $summaryLines = array_slice($traceLines, 0, $lines);

        return implode("\n", $summaryLines);
    }
}
