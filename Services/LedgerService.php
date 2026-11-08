<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\LedgerAccount;
use App\Apps\CmsproVbank\Models\LedgerEntry;
use App\Apps\CmsproVbank\Models\LedgerVoucher;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 复式总账服务
 *
 * 每笔资金运动都生成借贷平衡的凭证：借方合计必须等于贷方合计，
 * 否则整笔拒绝。科目余额按「余额方向」增减，支持红字冲正与试算平衡。
 */
class LedgerService
{
    /** 会计科目编码 */
    public const CASH = '1001';             // 库存现金（资产）
    public const DUE_FROM_BANK = '1002';    // 存放同业 / 保障基金专户（资产）
    public const LOANS = '1201';            // 发放贷款（资产）
    public const DEPOSITS = '2001';              // 吸收存款（负债）
    public const INTEREST_PAYABLE = '2002';      // 应付利息（负债）
    public const WITHDRAWAL_PAYABLE = '2003';    // 应付待付提款（负债，现金不足排队时挂账）
    public const INTERBANK_BORROWING = '2004';   // 同业拆入（负债，补付排队款时融入资金）
    public const CAPITAL = '3001';               // 实收资本（权益）
    public const INTEREST_INCOME = '4001';  // 利息收入（收入）
    public const FEE_INCOME = '4002';       // 手续费收入（收入）
    public const INTEREST_EXPENSE = '5001'; // 利息支出（费用）
    public const FEE_EXPENSE = '5002';      // 手续费支出（费用）

    /**
     * 初始化会计科目表（幂等，安装与每次记账前均可调用）
     */
    public function ensureAccounts(): void
    {
        $definitions = [
            [self::CASH, '库存现金', 1, 1],
            [self::DUE_FROM_BANK, '存放同业及保障基金专户', 1, 1],
            [self::LOANS, '发放贷款', 1, 1],
            [self::DEPOSITS, '吸收存款', 2, 2],
            [self::INTEREST_PAYABLE, '应付利息', 2, 2],
            [self::WITHDRAWAL_PAYABLE, '应付待付提款', 2, 2],
            [self::INTERBANK_BORROWING, '同业拆入', 2, 2],
            [self::CAPITAL, '实收资本', 3, 2],
            [self::INTEREST_INCOME, '利息收入', 4, 2],
            [self::FEE_INCOME, '手续费收入', 4, 2],
            [self::INTEREST_EXPENSE, '利息支出', 5, 1],
            [self::FEE_EXPENSE, '手续费支出', 5, 1],
        ];

        foreach ($definitions as [$code, $name, $category, $direction]) {
            LedgerAccount::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'category' => $category, 'direction' => $direction, 'balance' => 0, 'status' => 1]
            );
        }
    }

    /**
     * 登记一笔复式凭证
     *
     * @param array<int,array{code:string,direction:int,amount:int,summary?:string}> $lines
     */
    public function post(string $type, array $lines, string $summary, int $operatorId = 0, ?string $businessDate = null): LedgerVoucher
    {
        $this->ensureAccounts();

        $debit = 0;
        $credit = 0;
        foreach ($lines as $line) {
            $amount = (int) ($line['amount'] ?? 0);
            if ($amount <= 0) {
                throw new BankException('分录金额必须大于 0');
            }
            if ((int) $line['direction'] === 1) {
                $debit += $amount;
            } elseif ((int) $line['direction'] === 2) {
                $credit += $amount;
            } else {
                throw new BankException('分录方向非法');
            }
        }

        if ($debit !== $credit) {
            throw new BankException('借贷不平衡，凭证已拒绝');
        }

        return DB::transaction(function () use ($type, $lines, $summary, $operatorId, $businessDate, $debit, $credit) {
            $voucher = LedgerVoucher::create([
                'voucher_no' => Money::number('VCH'),
                'voucher_type' => $type,
                'business_date' => $businessDate ?: gmdate('Y-m-d'),
                'summary' => mb_substr($summary, 0, 250),
                'total_debit' => $debit,
                'total_credit' => $credit,
                'operator_id' => $operatorId,
                'status' => 1,
            ]);

            foreach ($lines as $line) {
                $account = LedgerAccount::where('code', $line['code'])->first();
                if (! $account) {
                    throw new BankException('会计科目不存在：' . $line['code']);
                }

                LedgerEntry::create([
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $account->id,
                    'direction' => (int) $line['direction'],
                    'amount' => (int) $line['amount'],
                    'summary' => mb_substr((string) ($line['summary'] ?? $summary), 0, 250),
                ]);

                $delta = (int) $line['direction'] === (int) $account->direction
                    ? (int) $line['amount']
                    : -((int) $line['amount']);
                $account->balance = (int) $account->balance + $delta;
                $account->save();
            }

            return $voucher;
        });
    }

    /**
     * 红字冲正：按原凭证分录反向登记，原凭证标记为已冲正
     */
    public function reverse(int $voucherId, int $operatorId = 0): LedgerVoucher
    {
        $original = LedgerVoucher::findOrFail($voucherId);
        if ((int) $original->status === 2) {
            throw new BankException('该凭证已冲正');
        }

        $lines = [];
        foreach (LedgerEntry::where('voucher_id', $voucherId)->get() as $entry) {
            $account = LedgerAccount::find($entry->ledger_account_id);
            $lines[] = [
                'code' => $account ? $account->code : self::CASH,
                'direction' => (int) $entry->direction === 1 ? 2 : 1,
                'amount' => (int) $entry->amount,
            ];
        }

        $voucher = $this->post('reverse', $lines, '冲正凭证 ' . $original->voucher_no, $operatorId);
        $original->status = 2;
        $original->save();

        return $voucher;
    }

    public function balanceOf(string $code): int
    {
        $account = LedgerAccount::where('code', $code)->first();

        return $account ? (int) $account->balance : 0;
    }

    /**
     * 试算平衡：全部科目余额按余额方向折算，借贷合计应相等
     */
    public function trialBalance(): array
    {
        $debit = 0;
        $credit = 0;
        foreach (LedgerAccount::where('status', 1)->get() as $account) {
            $balance = (int) $account->balance;
            if ((int) $account->direction === 1) {
                $debit += max(0, $balance);
                $credit += max(0, -$balance);
            } else {
                $credit += max(0, $balance);
                $debit += max(0, -$balance);
            }
        }

        return [
            'debit' => $debit,
            'credit' => $credit,
            'balanced' => $debit === $credit,
        ];
    }

    /**
     * 注入银行实收资本（安装时执行一次，幂等）
     */
    public function capitalize(int $amountFen): void
    {
        if ($amountFen <= 0 || $this->balanceOf(self::CAPITAL) > 0) {
            return;
        }

        $this->post('capital', [
            ['code' => self::CASH, 'direction' => 1, 'amount' => $amountFen],
            ['code' => self::CAPITAL, 'direction' => 2, 'amount' => $amountFen],
        ], '银行实收资本注入');
    }
}
