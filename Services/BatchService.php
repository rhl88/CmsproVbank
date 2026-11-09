<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\BatchRun;
use App\Apps\CmsproVbank\Models\ClearingBatch;
use App\Apps\CmsproVbank\Models\Customer;
use App\Apps\CmsproVbank\Models\Deposit;
use App\Apps\CmsproVbank\Models\InsuranceFund;
use App\Apps\CmsproVbank\Models\WithdrawalQueue;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 日终批处理服务
 *
 * 六类作业：日切（逐日计息 + 日终清算）、月结（活期结息 + 账单 + 逾期）、
 * 年结（报表 + 存款清退）、清退、提款队列补付、存款保障基金一次性处置。
 * 每次执行留痕 batch_runs，失败状态与摘要可查。
 */
class BatchService
{
    public function __construct(
        private InterestService $interest,
        private AccountService $accounts,
        private CardService $cards,
        private LoanService $loans,
        private ReportService $reports,
        private LedgerService $ledger,
        private WalletService $wallet,
        private SettingsService $settings,
        private RiskService $risk
    ) {
    }

    public function run(int $runType, string $date, int $operatorId = 0): BatchRun
    {
        if (! $this->settings->boolVal('batch_enabled')) {
            throw new BankException('日终批处理已在后台关闭');
        }

        $batch = BatchRun::create([
            'run_no' => Money::number('BAT'),
            'run_type' => $runType,
            'business_date' => $date,
            'started_at' => now()->format('Y-m-d H:i:s'),
            'finished_at' => null,
            'status' => 1,
        ]);

        try {
            $summary = match ($runType) {
                1 => $this->daily($date),
                2 => $this->monthly($date),
                3 => $this->yearly($date),
                4 => $this->clearDeposits($date),
                5 => $this->processQueue(),
                6 => $this->disposeInsuranceFund(),
                default => throw new BankException('未知的批处理类型'),
            };

            $batch->status = 2;
            $batch->summary = is_array($summary) ? json_encode($summary, JSON_UNESCAPED_UNICODE) : (string) $summary;
        } catch (\Throwable $e) {
            $batch->status = 3;
            $batch->summary = mb_substr($e->getMessage(), 0, 500);
            $batch->finished_at = now()->format('Y-m-d H:i:s');
            $batch->save();
            throw $e;
        }

        $batch->finished_at = now()->format('Y-m-d H:i:s');
        $batch->save();
        $this->risk->audit('batch', '执行批处理', $batch->id, '类型 ' . $runType . ' 账务日 ' . $date, 1, $operatorId);

        return $batch;
    }

    private function daily(string $date): array
    {
        $accrued = $this->interest->accrueDaily($date);
        // 只做两次聚合查询，避免把当日全部流水载入内存（P2/P3）
        $dayQuery = \App\Apps\CmsproVbank\Models\Transfer::where('create_time', '>=', $date . ' 00:00:00')
            ->where('create_time', '<=', $date . ' 23:59:59');
        $dayCount = (clone $dayQuery)->count();
        $dayAmount = (int) (clone $dayQuery)->sum('amount');
        ClearingBatch::create([
            'batch_no' => Money::number('CLR'),
            'batch_date' => $date,
            'channel' => 3,
            'total_count' => $dayCount,
            'total_amount' => $dayAmount,
            'difference_amount' => 0,
            'status' => 2,
        ]);

        // 日切重置当日累计交易额
        Account::query()->update(['daily_turnover' => 0]);

        return ['accrued_accounts' => $accrued, 'rate' => $this->interest->rateFor($date), 'cleared' => $dayCount];
    }

    private function monthly(string $date): array
    {
        $month = substr($date, 0, 7);

        return array_merge(
            ['month' => $month, 'interest' => $this->interest->settleMonth($month)],
            ['overdue_bills' => $this->cards->generateBills($date)],
            ['overdue_loans' => $this->loans->overdueCheck($date)],
            ['reports' => count($this->reports->snapshot($date))]
        );
    }

    private function yearly(string $date): array
    {
        $cleared = $this->clearDeposits($date);
        $this->reports->snapshot($date);

        return $cleared;
    }

    /**
     * 存款清退：所有在计息的定期按首尾两天都算的日数结息，本息回活期；
     * 随后整个活期余额退回客户钱包，账户余额归零。
     */
    public function clearDeposits(string $endDate): array
    {
        $clearedDeposits = 0;
        $clearedAccounts = 0;
        $total = 0;

        DB::transaction(function () use ($endDate, &$clearedDeposits, &$clearedAccounts, &$total) {
            Deposit::where('status', 1)->chunkById(200, function ($deposits) use ($endDate, &$clearedDeposits) {
                foreach ($deposits as $deposit) {
                $interest = $this->interest->interestByDays($deposit, $endDate);
                $account = Account::find($deposit->account_id);
                if ($account) {
                    $account->balance = (int) $account->balance + (int) $deposit->principal + $interest;
                    $account->available = (int) $account->available + (int) $deposit->principal + $interest;
                    $account->save();
                }
                $deposit->accrued_interest = $interest;
                $deposit->status = 4;
                $deposit->withdraw_date = $endDate;
                $deposit->save();
                $clearedDeposits++;
                }
            });

            Account::where('account_type', 1)->where('balance', '>', 0)
                ->chunkById(200, function ($accounts) use (&$clearedAccounts, &$total) {
                foreach ($accounts as $account) {
                $customer = Customer::find($account->customer_id);
                if (! $customer) {
                    continue;
                }
                $amount = (int) $account->balance;
                $this->wallet->credit($customer->user_id, $amount, '存款清退退回钱包');
                $this->accounts->record($account, 2, 2, $amount, 0, $amount, 5, '清退退回钱包');
                $account->balance = 0;
                $account->available = 0;
                $account->save();
                $total += $amount;
                $clearedAccounts++;
                }
            });

            if ($total > 0) {
                $this->ledger->post('batch', [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $total],
                    ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $total],
                ], '存款清退 ' . $endDate);
            }
        });

        return ['deposits' => $clearedDeposits, 'accounts' => $clearedAccounts, 'amount' => $total];
    }

    /**
     * 提款队列补付：按申请先后，同业拆入资金后补付客户钱包
     *
     * 取款时未付部分已挂在「应付待付提款」负债上，此处先拆入资金补足现金，
     * 再冲销该负债并把现金付给客户钱包，两笔凭证各自借贷平衡。
     */
    public function processQueue(): array
    {
        $paid = 0;
        $orders = 0;

        DB::transaction(function () use (&$paid, &$orders) {
            WithdrawalQueue::whereIn('status', [1, 2])->orderBy('id')
                ->chunkById(200, function ($queues) use (&$paid, &$orders) {
                foreach ($queues as $queue) {
                $need = (int) $queue->amount - (int) $queue->paid_amount;
                if ($need <= 0) {
                    $queue->status = 3;
                    $queue->save();
                    continue;
                }

                // 第一笔：同业拆入补足现金（资产增加 / 拆入负债增加）
                $this->ledger->post('batch', [
                    ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => $need],
                    ['code' => LedgerService::INTERBANK_BORROWING, 'direction' => 2, 'amount' => $need],
                ], '提款队列同业拆入 ' . $queue->id);

                // 第二笔：冲销待付提款负债并支付现金
                $this->ledger->post('batch', [
                    ['code' => LedgerService::WITHDRAWAL_PAYABLE, 'direction' => 1, 'amount' => $need],
                    ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $need],
                ], '提款队列补付 ' . $queue->id);

                $customer = Customer::find($queue->customer_id);
                if (! $customer) {
                    continue;
                }
                $this->wallet->credit($customer->user_id, $need, '提款队列补付');

                $queue->paid_amount = (int) $queue->paid_amount + $need;
                $queue->status = 3;
                $queue->last_pay_time = now()->format('Y-m-d H:i:s');
                $queue->save();
                $paid += $need;
                $orders++;
                }
            });
        });

        return ['orders' => $orders, 'amount' => $paid];
    }

    /**
     * 存款保障基金实缴：资金从银行现金转入独立的保障基金专户
     */
    public function seedFund(int $amountFen, int $operatorId = 0): InsuranceFund
    {
        if ($amountFen <= 0) {
            throw new BankException('实缴金额必须大于 0');
        }

        return DB::transaction(function () use ($amountFen, $operatorId) {
            $this->ledger->post('batch', [
                ['code' => LedgerService::DUE_FROM_BANK, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
            ], '存款保障基金实缴');

            $fund = InsuranceFund::create([
                'fund_no' => Money::number('FUN'),
                'direction' => 1,
                'amount' => $amountFen,
                'balance' => $this->fundBalance() + $amountFen,
                'customer_id' => 0,
                'snapshot' => '',
                'disposed' => 0,
                'status' => 1,
            ]);
            $this->risk->audit('insurance', '保障基金实缴', $fund->id, '金额 ' . Money::format($amountFen), 1, $operatorId);

            return $fund;
        });
    }

    public function fundBalance(): int
    {
        $last = InsuranceFund::where('status', 1)->orderBy('id', 'desc')->first();

        return $last ? (int) $last->balance : 0;
    }

    /**
     * 一次性保障处置：按同一时刻快照分配基金，优先照顾小额存款
     *
     * 每位存款人债权 c = 活期余额 + 排队中未付取款；保障上限 L。
     * p = min(c, L)；基金不足按 p 比例分配，充足则先付 p，
     * 剩余再按 (c − p) 比例分配且不超过各自 c − p。处置只做一次。
     */
    public function disposeInsuranceFund(): array
    {
        if (InsuranceFund::where('disposed', 1)->exists()) {
            throw new BankException('保障处置在整个存续期只做一次');
        }
        $fund = $this->fundBalance();
        if ($fund <= 0) {
            throw new BankException('保障基金余额为 0，无法处置');
        }

        $limit = $this->settings->intVal('insurance_limit');

        // 三次聚合预取债权，避免逐客户 N+1 查询；客户按 chunkById 分批读入
        $balances = Account::where('account_type', 1)
            ->selectRaw('customer_id, SUM(balance) AS total')->groupBy('customer_id')
            ->pluck('total', 'customer_id');
        $queuedAmount = WithdrawalQueue::whereIn('status', [1, 2])
            ->selectRaw('customer_id, SUM(amount) AS total')->groupBy('customer_id')
            ->pluck('total', 'customer_id');
        $queuedPaid = WithdrawalQueue::whereIn('status', [1, 2])
            ->selectRaw('customer_id, SUM(paid_amount) AS total')->groupBy('customer_id')
            ->pluck('total', 'customer_id');

        $claims = [];
        Customer::where('status', 1)->select(['id', 'user_id'])
            ->chunkById(200, function ($customers) use (&$claims, $balances, $queuedAmount, $queuedPaid) {
                foreach ($customers as $customer) {
                    $id = $customer->id;
                    $balance = (int) $balances->get($id, 0);
                    $queued = (int) $queuedAmount->get($id, 0) - (int) $queuedPaid->get($id, 0);
                    $claim = max(0, $balance + $queued);
                    if ($claim > 0) {
                        $claims[$id] = ['user_id' => $customer->user_id, 'claim' => $claim, 'balance' => $balance];
                    }
                }
            });

        $priority = [];
        $sumPriority = 0;
        foreach ($claims as $id => $item) {
            $p = min($item['claim'], $limit);
            $priority[$id] = $p;
            $sumPriority += $p;
        }

        $payout = [];
        $remain = $fund;
        if ($sumPriority > 0 && $fund < $sumPriority) {
            foreach ($priority as $id => $p) {
                $payout[$id] = (int) floor($fund * $p / $sumPriority);
            }
        } else {
            foreach ($priority as $id => $p) {
                $payout[$id] = $p;
            }
            $remain = $fund - $sumPriority;
            $restSum = array_sum(array_map(fn ($id, $item) => $item['claim'] - $priority[$id], array_keys($claims), $claims));
            if ($remain > 0 && $restSum > 0) {
                foreach ($claims as $id => $item) {
                    $extra = (int) floor($remain * ($item['claim'] - $priority[$id]) / $restSum);
                    $payout[$id] += min($extra, $item['claim'] - $priority[$id]);
                }
            }
        }

        $total = 0;
        DB::transaction(function () use ($payout, $claims, &$total) {
            $balance = $this->fundBalance();
            // 一次性取出相关活期账户，避免循环内逐条查询（P4）
            $accountMap = Account::where('account_type', 1)
                ->whereIn('customer_id', array_keys($payout))
                ->get()->keyBy('customer_id');
            foreach ($payout as $customerId => $amount) {
                $amount = min($amount, $balance, $claims[$customerId]['claim']);
                if ($amount <= 0) {
                    continue;
                }
                $this->wallet->credit($claims[$customerId]['user_id'], $amount, '存款保障基金赔付');
                $account = $accountMap->get($customerId);
                if ($account) {
                    $deduct = min($amount, (int) $account->balance);
                    $account->balance = (int) $account->balance - $deduct;
                    $account->available = max(0, (int) $account->available - $deduct);
                    $account->save();
                    $this->accounts->record($account, 16, 2, $deduct, 0, (int) $account->balance + $deduct, 5, '保障赔付冲减债权');
                }
                $balance -= $amount;
                $total += $amount;
            }

            InsuranceFund::create([
                'fund_no' => Money::number('FUN'),
                'direction' => 2,
                'amount' => $total,
                'balance' => $balance,
                'customer_id' => 0,
                'snapshot' => json_encode(['claims' => $claims, 'payout' => $payout], JSON_UNESCAPED_UNICODE),
                'disposed' => 1,
                'status' => 1,
            ]);
        });

        return ['fund' => $fund, 'claimants' => count($claims), 'paid' => $total, 'payout' => $payout];
    }

    public function runs(array $params = []): array
    {
        $query = BatchRun::query();
        if (($params['run_type'] ?? '') !== '') {
            $query->where('run_type', (int) $params['run_type']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
