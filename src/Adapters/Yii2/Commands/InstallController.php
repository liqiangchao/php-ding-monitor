<?php

namespace PhpDingMonitor\Adapters\Yii2\Commands;

use yii\console\Controller;
use yii\helpers\Console;

/**
 * Yii2 钉钉异常通知安装命令
 * 使用: php yii ding-monitor/install
 */
class InstallController extends Controller
{
    /**
     * 安装钉钉异常通知SDK
     * 发布配置并提供注册指引
     */
    public function actionIndex()
    {
        $this->stdout("🚀 开始安装 PhpDingMonitor...\n\n", Console::FG_GREEN);

        // 1. 发布配置到params
        $this->publishConfig();

        // 2. 显示注册指引
        $this->showRegistrationGuide();

        // 3. 后续步骤
        $this->showNextSteps();
    }

    /**
     * 发布配置模板
     */
    private function publishConfig(): void
    {
        $sourceConfig = dirname(__DIR__, 3) . '/config/php-ding-monitor.php';
        $appBasePath = \Yii::getAlias('@app');
        $targetDir = $appBasePath . '/config';
        $targetConfig = $targetDir . '/php-ding-monitor.php';

        if (file_exists($targetConfig)) {
            $this->stdout("⚡ 配置文件已存在: config/php-ding-monitor.php\n", Console::FG_YELLOW);
        } else {
            // 生成Yii2格式的配置文件
            $configContent = $this->generateYiiConfig();
            file_put_contents($targetConfig, $configContent);
            $this->stdout("✅ 配置文件已发布: config/php-ding-monitor.php\n", Console::FG_GREEN);
        }
    }

    /**
     * 生成Yii2格式的配置文件
     */
    private function generateYiiConfig(): string
    {
        return <<<'PHP'
<?php
/**
 * 钉钉异常通知SDK配置
 * 将此文件内容合并到 params 配置中的 'phpDingMonitor' 键下
 */
return [
    // 是否启用异常通知
    'enabled' => true,

    // 生效环境列表
    'environments' => ['production'],

    // 通知通道: work_notice 或 robot
    'channel' => 'robot',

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
        'corp_id' => '',
        'app_key' => '',
        'app_secret' => '',
        'agent_id' => '',
        'userid_list' => [],
    ],

    // 钉钉群机器人配置
    'robot' => [
        'webhook' => '',
        'secret' => '',
        'at_mobiles' => [],
        'at_all' => false,
    ],
];
PHP;
    }

    /**
     * 显示注册指引
     */
    private function showRegistrationGuide(): void
    {
        $this->stdout("\n", Console::FG_GREEN);
        $this->stdout("请按以下步骤完成注册：\n\n", Console::BOLD);

        $this->stdout("1️⃣  在 config/params.php 中加入配置：\n", Console::FG_CYAN);
        $this->stdout("    'phpDingMonitor' => require __DIR__ . '/php-ding-monitor.php',\n\n");

        $this->stdout("2️⃣  在 config/web.php 的 bootstrap 中注册（Web应用）：\n", Console::FG_CYAN);
        $this->stdout("    'bootstrap' => [\n");
        $this->stdout("        \\PhpDingMonitor\\Adapters\\Yii2\\Bootstrap::class,\n");
        $this->stdout("    ],\n\n");

        $this->stdout("3️⃣  在 config/console.php 的 bootstrap 中注册（控制台/定时任务）：\n", Console::FG_CYAN);
        $this->stdout("    'bootstrap' => [\n");
        $this->stdout("        \\PhpDingMonitor\\Adapters\\Yii2\\ConsoleBootstrap::class,\n");
        $this->stdout("    ],\n\n");

        $this->stdout("4️⃣  (可选) 替换错误处理器获得更完整的集成：\n", Console::FG_CYAN);
        $this->stdout("    'components' => [\n");
        $this->stdout("        'errorHandler' => [\n");
        $this->stdout("            'class' => \\PhpDingMonitor\\Adapters\\Yii2\\ErrorHandler::class,\n");
        $this->stdout("        ],\n");
        $this->stdout("    ],\n\n");
    }

    /**
     * 显示后续步骤
     */
    private function showNextSteps(): void
    {
        $this->stdout("========================================\n", Console::FG_GREEN);
        $this->stdout("🎉 安装完成！请编辑配置文件：\n", Console::FG_GREEN);
        $this->stdout("========================================\n\n", Console::FG_GREEN);
        $this->stdout("编辑 config/php-ding-monitor.php 填入钉钉参数\n\n");
        $this->stdout("📖 详细文档请查看: README.md\n", Console::FG_CYAN);
    }
}
