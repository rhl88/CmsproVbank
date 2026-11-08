<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\AuditLog;
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\Drivers\FinanceWalletDriver;
use App\Apps\CmsproVbank\Services\Drivers\InternalWalletDriver;
use App\Apps\CmsproVbank\Services\Drivers\PointsWalletDriver;

/**
 * 资金底座可切换测试：后台配置决定钱包落在内置账本 / Points / Finance
 */
class WalletModeTest extends VbankTestCase
{
    public function test_default_mode_is_internal_and_driver_is_internal(): void
    {
        $wallet = $this->bank()->wallet();
        $this->assertSame('internal', $wallet->mode());
        $this->assertInstanceOf(InternalWalletDriver::class, $wallet->driver());
        $this->assertTrue($wallet->driver()->available());
    }

    public function test_available_modes_exposes_three_drivers_with_current_flag(): void
    {
        $modes = $this->bank()->wallet()->availableModes();

        $this->assertCount(3, $modes);
        $this->assertSame(['internal', 'points', 'finance'], array_column($modes, 'mode'));
        $this->assertTrue($modes[0]['available'], '内置账本永远可用');
        $this->assertTrue($modes[0]['current']);
        $this->assertFalse($modes[1]['current']);
        $this->assertFalse($modes[2]['current']);
        foreach ($modes as $mode) {
            $this->assertNotEmpty($mode['label']);
        }
    }

    public function test_backend_config_switches_driver_without_changing_business_code(): void
    {
        $wallet = $this->bank()->wallet();
        $settings = $this->bank()->settings();

        $settings->save(['ledger_mode' => 'points']);
        $this->assertSame('points', $wallet->mode());
        $this->assertInstanceOf(PointsWalletDriver::class, $wallet->driver());

        $settings->save(['ledger_mode' => 'finance']);
        $this->assertSame('finance', $wallet->mode());
        $this->assertInstanceOf(FinanceWalletDriver::class, $wallet->driver());

        $settings->save(['ledger_mode' => 'internal']);
        $this->assertSame('internal', $wallet->mode());
        $this->assertInstanceOf(InternalWalletDriver::class, $wallet->driver());
    }

    public function test_switch_mode_rejects_unknown_mode(): void
    {
        $this->expectException(BankException::class);
        $this->expectExceptionMessage('未知的资金底座类型');
        $this->bank()->wallet()->switchMode('crypto');
    }

    public function test_switch_mode_handles_dependency_availability(): void
    {
        $unavailable = array_values(array_filter(
            $this->bank()->wallet()->availableModes(),
            fn (array $mode): bool => ! $mode['available']
        ));

        if ($unavailable !== []) {
            // 依赖应用缺失：切换必须明确拒绝，不允许静默降级
            try {
                $this->bank()->wallet()->switchMode($unavailable[0]['mode']);
                $this->fail('目标底座依赖不可用时应拒绝切换');
            } catch (BankException $e) {
                $this->assertStringContainsString('依赖的应用未安装或未启用', $e->getMessage());
            }

            return;
        }

        // 依赖应用齐备：切换到依赖式底座并验证配置可读回，再切回内置账本
        $this->assertSame('points', $this->bank()->wallet()->switchMode('points', 1));
        $this->assertSame('points', $this->bank()->settings()->stringVal('ledger_mode'));
        $this->bank()->wallet()->switchMode('internal', 1);
        $this->assertSame('internal', $this->bank()->wallet()->mode());
    }

    public function test_switch_mode_updates_config_and_writes_audit_log(): void
    {
        $this->bank()->wallet()->switchMode('internal', 1);

        $this->assertSame('internal', $this->bank()->settings()->stringVal('ledger_mode'));
        $this->assertTrue(AuditLog::where('module', 'settings')->exists());
    }

    public function test_saving_ignores_keys_outside_manifest(): void
    {
        $saved = $this->bank()->settings()->save(['not_a_real_key' => 'x']);
        $this->assertSame([], $saved);
    }
}
