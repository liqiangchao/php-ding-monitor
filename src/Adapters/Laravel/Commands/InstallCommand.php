<?php

namespace PhpDingMonitor\Adapters\Laravel\Commands;

use Illuminate\Console\Command;

/**
 * 钉钉异常通知 SDK 安装命令
 * 自动完成配置发布和中间件注册
 */
class InstallCommand extends Command
{
    protected $signature = 'ding-monitor:install {--force : 强制覆盖已有配置文件}';
    protected $description = '安装钉钉异常通知SDK：发布配置文件并注册全局中间件';

    public function handle(): int
    {
        $this->info('🚀 开始安装 PhpDingMonitor...');
        $this->newLine();

        // 1. 发布配置文件
        $this->publishConfig();

        // 2. 注册全局中间件
        $this->registerMiddleware();

        // 3. 输出后续配置提示
        $this->showNextSteps();

        return 0;
    }

    /**
     * 发布配置文件
     */
    private function publishConfig(): void
    {
        $configPath = config_path('php-ding-monitor.php');

        if (file_exists($configPath) && !$this->option('force')) {
            $this->warn('⚡ 配置文件已存在: config/php-ding-monitor.php');
            if (!$this->confirm('是否覆盖现有配置文件?', false)) {
                $this->info('  跳过配置文件发布');
                return;
            }
        }

        $this->call('vendor:publish', [
            '--tag' => 'php-ding-monitor',
            '--force' => true,
        ]);

        $this->info('✅ 配置文件已发布: config/php-ding-monitor.php');
    }

    /**
     * 自动注册全局中间件到 Http/Kernel.php
     */
    private function registerMiddleware(): void
    {
        $kernelPath = app_path('Http/Kernel.php');

        if (!file_exists($kernelPath)) {
            $this->warn('⚠️ 未找到 app/Http/Kernel.php，跳过中间件自动注册');
            $this->info('  请手动将以下中间件添加到全局中间件组:');
            $this->line('  \\PhpDingMonitor\\Adapters\\Laravel\\Middleware::class');
            return;
        }

        $kernelContent = file_get_contents($kernelPath);
        $middlewareClass = '\\PhpDingMonitor\\Adapters\\Laravel\\Middleware::class';

        // 检查是否已注册
        if (strpos($kernelContent, 'PhpDingMonitor\\Adapters\\Laravel\\Middleware') !== false) {
            $this->info('✅ 中间件已注册，跳过');
            return;
        }

        // 查找 $middleware 数组并在末尾添加
        // 匹配模式: protected $middleware = [...];
        $pattern = '/(protected\s+\$middleware\s*=\s*\[)(.*?)(\];)/s';

        if (preg_match($pattern, $kernelContent, $matches)) {
            $existingItems = rtrim($matches[2]);
            // 确保上一项末尾有逗号
            $trimmedItems = trim($existingItems);
            if (!empty($trimmedItems) && substr($trimmedItems, -1) !== ',') {
                $existingItems .= ',';
            }
            $newContent = $matches[1] . $existingItems . "\n        " . $middlewareClass . ",\n    " . $matches[3];

            // 用 str_replace 方式更可靠
            $kernelContent = str_replace($matches[0], $newContent, $kernelContent);

            file_put_contents($kernelPath, $kernelContent);
            $this->info('✅ 全局中间件已注册到 app/Http/Kernel.php');
        } else {
            // 如果是 Laravel 11+ 使用 bootstrap/app.php 方式
            $this->warn('⚠️ 未找到 $middleware 数组定义');
            $this->info('  如果使用 Laravel 11+，请在 bootstrap/app.php 中添加:');
            $this->line('  ->withMiddleware(function (Middleware $middleware) {');
            $this->line('      $middleware->append(\\PhpDingMonitor\\Adapters\\Laravel\\Middleware::class);');
            $this->line('  })');
            $this->newLine();
            $this->info('  或在 app/Http/Kernel.php 的 $middleware 数组中手动添加:');
            $this->line('  ' . $middlewareClass);
        }
    }

    /**
     * 显示后续配置步骤
     */
    private function showNextSteps(): void
    {
        $this->newLine();
        $this->info('========================================');
        $this->info('🎉 安装完成！请完成以下配置：');
        $this->info('========================================');
        $this->newLine();
        $this->line('1. 在 .env 文件中配置钉钉参数:');
        $this->newLine();
        $this->line('   # 使用群机器人模式（默认）');
        $this->line('   DING_MONITOR_CHANNEL=robot');
        $this->line('   DING_ROBOT_WEBHOOK=https://oapi.dingtalk.com/robot/send?access_token=xxx');
        $this->line('   DING_ROBOT_SECRET=SECxxx');
        $this->newLine();
        $this->line('   # 或使用工作通知模式');
        $this->line('   DING_MONITOR_CHANNEL=work_notice');
        $this->line('   DING_CORP_ID=your_corp_id');
        $this->line('   DING_APP_KEY=your_app_key');
        $this->line('   DING_APP_SECRET=your_app_secret');
        $this->line('   DING_AGENT_ID=your_agent_id');
        $this->newLine();
        $this->line('2. 在 config/php-ding-monitor.php 中配置接收人:');
        $this->line('   - 工作通知: userid_list');
        $this->line('   - 群机器人: at_mobiles');
        $this->newLine();
        $this->line('3. (可选) 在 app/Exceptions/Handler.php 的 report 方法中集成:');
        $this->line('   use PhpDingMonitor\\Adapters\\Laravel\\ExceptionReportTrait;');
        $this->newLine();
        $this->info('📖 详细文档请查看: README.md');
    }
}
