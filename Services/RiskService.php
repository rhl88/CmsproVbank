<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\AuditLog;
use App\Apps\CmsproVbank\Models\Customer;
use App\Apps\CmsproVbank\Models\RiskEvent;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 风控与审计服务
 *
 * 交易前做 KYC / 黑名单 / 单笔限额 / 单日累计限额检查；
 * 大额与可疑交易登记事件供反洗钱复核；所有关键操作写入审计日志。
 */
class RiskService
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * 交易前置风控检查，命中硬规则抛异常阻断，软规则只登记事件
     */
    public function checkTransaction(Customer $customer, Account $account, int $amountFen, int $channel = 2): void
    {
        if ($amountFen <= 0) {
            throw new BankException('交易金额必须大于 0');
        }
        if ((int) $customer->status !== 1 || (int) $customer->blacklist === 1) {
            $this->record(4, $customer, $account, $amountFen, 'BLACKLIST_OR_FROZEN', '冻结或黑名单客户尝试交易', 3);
            throw new BankException('客户状态异常，交易被风控拦截');
        }
        if ((int) $customer->kyc_status !== 2) {
            throw new BankException('客户未完成实名认证（KYC）');
        }
        if ((int) $account->status !== 1) {
            throw new BankException('账户状态异常，无法交易');
        }

        $singleLimit = $this->settings->intVal('single_limit');
        if ($singleLimit > 0 && $amountFen > $singleLimit) {
            $this->record(1, $customer, $account, $amountFen, 'SINGLE_LIMIT', '单笔金额超过限额', 3);
            throw new BankException('单笔金额超过限额，需风控复核');
        }

        $dailyLimit = $this->settings->intVal('daily_limit');
        if ($dailyLimit > 0 && (int) $account->daily_turnover + $amountFen > $dailyLimit) {
            $this->record(1, $customer, $account, $amountFen, 'DAILY_LIMIT', '单日累计金额超过限额', 3);
            throw new BankException('单日累计金额超过限额，交易被拦截');
        }

        $amlThreshold = $this->settings->intVal('aml_threshold');
        if ($amlThreshold > 0 && $amountFen >= $amlThreshold) {
            $this->record(2, $customer, $account, $amountFen, 'AML_LARGE', '达到大额交易报告阈值', 2);
        }
    }

    public function record(
        int $eventType,
        ?Customer $customer,
        ?Account $account,
        int $amountFen,
        string $ruleCode,
        string $detail,
        int $level = 1,
        int $transactionId = 0
    ): RiskEvent {
        return RiskEvent::create([
            'event_type' => $eventType,
            'customer_id' => $customer?->id ?? 0,
            'account_id' => $account?->id ?? 0,
            'transaction_id' => $transactionId,
            'amount' => $amountFen,
            'rule_code' => $ruleCode,
            'detail' => mb_substr($detail, 0, 250),
            'level' => $level,
            'status' => 1,
            'handler_id' => 0,
            'handled_at' => null,
        ]);
    }

    public function handleEvent(int $id, int $status, int $handlerId = 0): RiskEvent
    {
        $event = RiskEvent::findOrFail($id);
        if (! in_array($status, [2, 3, 4], true)) {
            throw new BankException('处置结果非法');
        }
        $event->status = $status;
        $event->handler_id = $handlerId;
        $event->handled_at = now()->format('Y-m-d H:i:s');
        $event->save();
        $this->audit('risk', '处置风控事件', $id, '处置结果 ' . $status, 1, $handlerId);

        return $event;
    }

    public function events(array $params = []): array
    {
        $query = RiskEvent::query();
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function audit(string $module, string $action, int $targetId, string $detail, int $operatorType = 3, int $operatorId = 0): AuditLog
    {
        return AuditLog::create([
            'operator_type' => $operatorType,
            'operator_id' => $operatorId,
            'module' => mb_substr($module, 0, 40),
            'action' => mb_substr($action, 0, 64),
            'target_id' => $targetId,
            'detail' => mb_substr($detail, 0, 250),
            'ip' => '',
        ]);
    }

    public function auditLogs(array $params = []): array
    {
        $query = AuditLog::query();
        if (($params['module'] ?? '') !== '') {
            $query->where('module', (string) $params['module']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
