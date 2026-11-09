<?php

namespace App\Apps\CmsproVbank;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Bank;
use App\Apps\CmsproVbank\Models\BankApplication;
use App\Apps\CmsproVbank\Models\RiskEvent;
use App\Apps\CmsproVbank\Models\WithdrawalQueue;
use App\Services\HookManager;

/**
 * 虚拟银行 · 钩子注册器
 *
 * 监听系统 Filter 注入仪表盘统计与待办；本应用的关键业务动作由控制器
 * 触发自定义 Action 钩子（cmspro.vbank.*），供其他应用扩展。
 * 每次注册必须传入第 4 个参数 app_id，保证禁用/卸载时可被批量摘除。
 */
class Hooks
{
    public const APP_ID = ServiceProvider::APP_ID;

    public function register(HookManager $hooks): void
    {
        $hooks->registerFilter('dashboard.stats', [$this, 'filterDashboardStats'], 10, self::APP_ID);
        $hooks->registerFilter('admin.notifications.todos', [$this, 'filterTodos'], 10, self::APP_ID);
        $hooks->registerAction('app.installed', [$this, 'onAppInstalled'], 10, self::APP_ID);
    }

    /**
     * 向系统仪表盘注入银行业务计数
     */
    public function filterDashboardStats($stats)
    {
        $stats = is_array($stats) ? $stats : [];
        try {
            $stats['vbank_accounts'] = Account::count();
            $stats['vbank_banks'] = Bank::count();
            $stats['vbank_pending_bank_applications'] = BankApplication::where('status', BankApplication::STATUS_PENDING)->count();
            $stats['vbank_pending_risk'] = RiskEvent::where('status', 1)->count();
            $stats['vbank_queued_withdrawals'] = WithdrawalQueue::whereIn('status', [1, 2])->count();
        } catch (\Throwable $e) {
            // 应用未安装（表不存在）时保持原统计，不影响系统仪表盘
        }

        return $stats;
    }

    /**
     * 向通知中心注入风控待办与提款队列待办
     */
    public function filterTodos($todos)
    {
        $todos = is_array($todos) ? $todos : [];
        try {
            $pendingApplications = BankApplication::where('status', BankApplication::STATUS_PENDING)->count();
            if ($pendingApplications > 0) {
                $todos[] = [
                    'key' => self::APP_ID . '.bank_application_pending',
                    'title' => '待审开设银行申请',
                    'count' => $pendingApplications,
                    'link' => '/admin/cmspro/vbank/bank-applications',
                    'permission_code' => 'cmspro.vbank.bank.manage',
                ];
            }

            $pending = RiskEvent::where('status', 1)->count();
            if ($pending > 0) {
                $todos[] = [
                    'key' => self::APP_ID . '.risk_pending',
                    'title' => '待处理风控事件',
                    'count' => $pending,
                    'link' => '/admin/cmspro/vbank/risks',
                    'permission_code' => 'cmspro.vbank.risk.manage',
                ];
            }

            $queued = WithdrawalQueue::whereIn('status', [1, 2])->count();
            if ($queued > 0) {
                $todos[] = [
                    'key' => self::APP_ID . '.withdrawal_queue',
                    'title' => '提款队列待补付',
                    'count' => $queued,
                    'link' => '/admin/cmspro/vbank/batches',
                    'permission_code' => 'cmspro.vbank.batch.run',
                ];
            }
        } catch (\Throwable $e) {
            // 表不存在时静默跳过
        }

        return $todos;
    }

    public function onAppInstalled($appId = null): void
    {
        // 安装后由 Install.php 完成种子数据初始化，此处仅保留扩展点
    }
}
