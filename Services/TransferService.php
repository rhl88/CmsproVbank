<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\ClearingBatch;
use App\Apps\CmsproVbank\Models\Transfer;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 支付结算服务
 *
 * 行内转账在存款负债科目内部对冲；跨行转账走模拟清算渠道并收手续费；
 * 支持整笔冲正（红字反向凭证 + 冲正流水），保证账务可追溯。
 */
class TransferService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private RiskService $risk,
        private LedgerService $ledger,
        private SettingsService $settings
    ) {
    }

    /**
     * 发起转账
     */
    public function transfer(
        int $userId,
        int $fromAccountId,
        string $toAccountNo,
        int $amountFen,
        string $purpose = '',
        string $toBankCode = '',
        int $channel = 2
    ): Transfer {
        [$customer, $from] = $this->accounts->ownedAccount($userId, $fromAccountId);
        $this->customers->assertUsable($customer);

        $crossBank = trim($toBankCode) !== '';
        $fee = $crossBank
            ? (int) ceil($amountFen * $this->settings->floatVal('transfer_fee_rate') / 1000)
            : 0;
        $total = $amountFen + $fee;

        $this->risk->checkTransaction($customer, $from, $total, $channel);
        if ((int) $from->available < $total) {
            throw new BankException('账户可用余额不足（含手续费）');
        }

        $to = $crossBank ? null : Account::where('account_no', $toAccountNo)->where('status', 1)->first();
        if (! $crossBank && ! $to) {
            throw new BankException('行内收款账户不存在或状态异常');
        }
        if ($to && (int) $to->id === (int) $from->id) {
            throw new BankException('不能向本人同一账户转账');
        }

        return DB::transaction(function () use ($customer, $from, $to, $toAccountNo, $amountFen, $fee, $total, $purpose, $toBankCode, $channel, $crossBank) {
            $before = (int) $from->balance;
            $from->balance = $before - $total;
            $from->available = (int) $from->available - $total;
            $from->daily_turnover = (int) $from->daily_turnover + $total;
            $from->save();

            $this->accounts->record($from, 3, 2, $amountFen, $fee, $before, $channel, '转账至 ' . $toAccountNo, $to?->id ?? 0);
            if ($fee > 0) {
                $this->accounts->record($from, 6, 2, $fee, 0, $before - $amountFen, $channel, '跨行转账手续费');
            }

            if ($to) {
                $toBefore = (int) $to->balance;
                $to->balance = $toBefore + $amountFen;
                $to->available = (int) $to->available + $amountFen;
                $to->save();
                $this->accounts->record($to, 4, 1, $amountFen, 0, $toBefore, $channel, '来自 ' . $from->account_no, $from->id);

                $this->ledger->post('transfer', [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                    ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $amountFen],
                ], '行内转账 ' . $from->account_no . ' → ' . $to->account_no);
            } else {
                $lines = [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $total],
                    ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
                ];
                if ($fee > 0) {
                    $lines[] = ['code' => LedgerService::FEE_INCOME, 'direction' => 2, 'amount' => $fee];
                }
                $this->ledger->post('transfer', $lines, '跨行汇出 ' . $toAccountNo);
            }

            $batchId = 0;
            if ($crossBank) {
                $batch = ClearingBatch::create([
                    'batch_no' => Money::number('CLR'),
                    'batch_date' => gmdate('Y-m-d'),
                    'channel' => 2,
                    'total_count' => 1,
                    'total_amount' => $amountFen,
                    'difference_amount' => 0,
                    'status' => 2,
                ]);
                $batchId = $batch->id;
            }

            $transfer = Transfer::create([
                'transfer_no' => Money::number('TRF'),
                'from_account_id' => $from->id,
                'to_account_id' => $to?->id ?? 0,
                'to_account_no' => $toAccountNo,
                'to_bank_code' => $toBankCode,
                'amount' => $amountFen,
                'fee' => $fee,
                'currency' => $from->currency,
                'purpose' => mb_substr($purpose, 0, 250),
                'status' => 2,
                'clearing_batch_id' => $batchId,
            ]);

            $this->risk->audit('transfer', '发起转账', $transfer->id, '金额 ' . Money::format($amountFen), 2, 0);

            return $transfer;
        });
    }

    /**
     * 整笔冲正：资金原路退回，登记反向凭证与冲正流水
     */
    public function reverse(int $transferId, int $operatorId = 0): Transfer
    {
        $transfer = Transfer::findOrFail($transferId);
        if (in_array((int) $transfer->status, [3, 4], true)) {
            throw new BankException('该转账已退汇或已冲正');
        }

        $from = Account::findOrFail($transfer->from_account_id);
        $to = $transfer->to_account_id ? Account::find($transfer->to_account_id) : null;
        $total = (int) $transfer->amount + (int) $transfer->fee;

        return DB::transaction(function () use ($transfer, $from, $to, $total, $operatorId) {
            $before = (int) $from->balance;
            $from->balance = $before + $total;
            $from->available = (int) $from->available + $total;
            $from->save();
            $this->accounts->record($from, 15, 1, $total, 0, $before, 5, '转账冲正退回');

            if ($to) {
                $toBefore = (int) $to->balance;
                $to->balance = max(0, $toBefore - (int) $transfer->amount);
                $to->available = max(0, (int) $to->available - (int) $transfer->amount);
                $to->save();
                $this->accounts->record($to, 15, 2, (int) $transfer->amount, 0, $toBefore, 5, '转账冲正扣回');
            }

            if ($to) {
                // 行内转账原本只在存款负债内部对冲，冲正同样不产生现金流动
                $lines = [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => (int) $transfer->amount],
                    ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => (int) $transfer->amount],
                ];
            } else {
                // 跨行汇出冲正：现金与手续费收入原路退回
                $lines = [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $total],
                    ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => (int) $transfer->amount],
                ];
                if ((int) $transfer->fee > 0) {
                    $lines[] = ['code' => LedgerService::FEE_INCOME, 'direction' => 1, 'amount' => (int) $transfer->fee];
                }
            }
            $this->ledger->post('reverse', $lines, '冲正转账 ' . $transfer->transfer_no, $operatorId);

            $transfer->status = 4;
            $transfer->save();
            $this->risk->audit('transfer', '冲正转账', $transfer->id, '退回 ' . Money::format($total), 1, $operatorId);

            return $transfer;
        });
    }

    public function list(array $params = []): array
    {
        $query = Transfer::query();
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['to_account_no'] ?? '') !== '') {
            $query->where('to_account_no', 'like', '%' . (string) $params['to_account_no'] . '%');
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function clearing(array $params = []): array
    {
        return ['items' => ClearingBatch::orderBy('id', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function transactions(array $params = []): array
    {
        $query = \App\Apps\CmsproVbank\Models\Transaction::query();
        foreach (['account_id', 'customer_id', 'type', 'status'] as $field) {
            if (($params[$field] ?? '') !== '') {
                $query->where($field, (int) $params[$field]);
            }
        }
        if (($params['start_date'] ?? '') !== '') {
            $query->where('business_date', '>=', (string) $params['start_date']);
        }
        if (($params['end_date'] ?? '') !== '') {
            $query->where('business_date', '<=', (string) $params['end_date']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
