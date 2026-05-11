<?php

namespace PhpDingMonitor\Adapters\ThinkPHP\Commands;

use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * ThinkPHP 钉钉异常通知安装命令
 * 自动发布配置文件并注册中间件
 */
class InstallCommand extends Command
{
    protected function configure()
    {
        $this->setName('ding-monitor:install')
            ->setDescription('安装钉钉异常通知SDK：发布配置文件并注册全局中间件');
    }

    protected function execute(Input $input, Output $output): int
    {
        $output->writeln('<info>🚀 开始安装 PhpDingMonitor...</info>');
        $output->writeln('');

        // 1. 发布配置文件
        $this->publishConfig($output);

        // 2. 注册全局中间件
        $this->registerMiddleware($output);

        // 3. 注册服务
        $this->registerService($output);

        // 4. 后续步骤提示
        $this->showNextSteps($output);

        return 0;
    }

    /**
     * 发布配置文件
     */
    private function publishConfig(Output $output): void
    {
        $sourceConfig = __DIR__ . '/../../../../config/php-ding-monitor.php';
        $targetConfig = $this->app->getConfigPath() . 'php_ding_monitor.php';

        if (file_exists($targetConfig)) {
            $output->writeln('<comment>⚡ 配置文件已存在: config/php_ding_monitor.php</comment>');
        } else {
            copy($sourceConfig, $targetConfig);
            $output->writeln('<info>✅ 配置文件已发布: config/php_ding_monitor.php</info>');
        }
    }

    /**
     * 注册全局中间件
     */
    private function registerMiddleware(Output $output): void
    {
        $middlewareFile = $this->app->getAppPath() . 'middleware.php';

        if (!file_exists($middlewareFile)) {
            // 创建middleware.php
            $content = "<?php\n\nreturn [\n    \\PhpDingMonitor\\Adapters\\ThinkPHP\\Middleware::class,\n];\n";
            file_put_contents($middlewareFile, $content);
            $output->writeln('<info>✅ 全局中间件文件已创建并注册</info>');
            return;
        }

        $content = file_get_contents($middlewareFile);
        $middlewareClass = 'PhpDingMonitor\\Adapters\\ThinkPHP\\Middleware';

        if (strpos($content, $middlewareClass) !== false) {
            $output->writeln('<info>✅ 中间件已注册，跳过</info>');
            return;
        }

        // 在 return 数组中追加
        $pattern = '/(return\s*\[)(.*?)(\];)/s';
        if (preg_match($pattern, $content, $matches)) {
            $existingItems = rtrim($matches[2]);
            $trimmedItems = trim($existingItems);
            if (!empty($trimmedItems) && substr($trimmedItems, -1) !== ',') {
                $existingItems .= ',';
            }
            $newEntry = "\\PhpDingMonitor\\Adapters\\ThinkPHP\\Middleware::class";
            $replacement = $matches[1] . $existingItems . "\n    " . $newEntry . ",\n" . $matches[3];
            $content = str_replace($matches[0], $replacement, $content);
            file_put_contents($middlewareFile, $content);
            $output->writeln('<info>✅ 全局中间件已注册到 app/middleware.php</info>');
        } else {
            $output->writeln('<comment>⚠️ 无法自动注册中间件，请手动在 app/middleware.php 中添加:</comment>');
            $output->writeln("    \\PhpDingMonitor\\Adapters\\ThinkPHP\\Middleware::class,");
        }
    }

    /**
     * 注册服务到 service.php
     */
    private function registerService(Output $output): void
    {
        $serviceFile = $this->app->getAppPath() . 'service.php';
        $serviceClass = 'PhpDingMonitor\\Adapters\\ThinkPHP\\Service';

        if (!file_exists($serviceFile)) {
            $content = "<?php\n\nreturn [\n    \\PhpDingMonitor\\Adapters\\ThinkPHP\\Service::class,\n];\n";
            file_put_contents($serviceFile, $content);
            $output->writeln('<info>✅ 服务文件已创建并注册</info>');
            return;
        }

        $content = file_get_contents($serviceFile);

        if (strpos($content, $serviceClass) !== false) {
            $output->writeln('<info>✅ 服务已注册，跳过</info>');
            return;
        }

        $pattern = '/(return\s*\[)(.*?)(\];)/s';
        if (preg_match($pattern, $content, $matches)) {
            $existingItems = rtrim($matches[2]);
            $trimmedItems = trim($existingItems);
            if (!empty($trimmedItems) && substr($trimmedItems, -1) !== ',') {
                $existingItems .= ',';
            }
            $newEntry = "\\PhpDingMonitor\\Adapters\\ThinkPHP\\Service::class";
            $replacement = $matches[1] . $existingItems . "\n    " . $newEntry . ",\n" . $matches[3];
            $content = str_replace($matches[0], $replacement, $content);
            file_put_contents($serviceFile, $content);
            $output->writeln('<info>✅ 服务已注册到 app/service.php</info>');
        } else {
            $output->writeln('<comment>⚠️ 无法自动注册服务，请手动在 app/service.php 中添加:</comment>');
            $output->writeln("    \\PhpDingMonitor\\Adapters\\ThinkPHP\\Service::class,");
        }
    }

    /**
     * 显示后续配置步骤
     */
    private function showNextSteps(Output $output): void
    {
        $output->writeln('');
        $output->writeln('<info>========================================</info>');
        $output->writeln('<info>🎉 安装完成！请完成以下配置：</info>');
        $output->writeln('<info>========================================</info>');
        $output->writeln('');
        $output->writeln('1. 编辑 config/php_ding_monitor.php 配置钉钉参数');
        $output->writeln('');
        $output->writeln('2. 群机器人模式配置:');
        $output->writeln("   'channel' => 'robot',");
        $output->writeln("   'robot' => [");
        $output->writeln("       'webhook' => 'https://oapi.dingtalk.com/robot/send?access_token=xxx',");
        $output->writeln("       'secret' => 'SECxxx',");
        $output->writeln("       'at_mobiles' => ['13800138000'],");
        $output->writeln("   ]");
        $output->writeln('');
        $output->writeln('3. 或工作通知模式:');
        $output->writeln("   'channel' => 'work_notice',");
        $output->writeln("   'work_notice' => [");
        $output->writeln("       'corp_id' => 'xxx', 'app_key' => 'xxx',");
        $output->writeln("       'app_secret' => 'xxx', 'agent_id' => 'xxx',");
        $output->writeln("       'userid_list' => ['user001'],");
        $output->writeln("   ]");
        $output->writeln('');
        $output->writeln('<info>📖 详细文档请查看: README.md</info>');
    }
}
