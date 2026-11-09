# CmsPro 虚拟银行应用扩展指南

> 版本：1.0.1 | 更新日期：2026-11-09
> 适用应用：`CmsproVbank` v1.0.1+（应用 ID `cmspro.vbank`）
> 官方文档：https://www.cmspro.cn/apps/cmspro.vbank

---

## 一、概述

本指南说明其他应用如何调用虚拟银行的 Service 层、监听其钩子、复用金额工具与模型，以及如何新增一种资金底座驱动。

扩展入口按优先级排列：

| 优先级 | 方式 | 适用场景 |
|--------|------|---------|
| 1 | `BankService` 门面 | 其他应用需要开户、查询余额、发起存入/取出/转账、触发批处理 |
| 2 | 自定义 Action 钩子 | 需要在银行交易发生后被动接收通知（不侵入银行业务代码） |
| 3 | `Money` 静态工具 | 复用分/元换算、银行家舍入、计息公式与单号生成 |
| 4 | 应用模型 | 只读查询银行数据（写入务必走 Service 层） |
| 5 | `WalletDriver` 契约 | 需要把客户钱包接到第四套资金账本 |

> **重要原则**：任何涉及资金变动的写入都必须通过 Service 层，不要直接 `Model::create()` 修改余额或总账。Service 层负责事务、复式凭证、风控检查与审计留痕，绕过它会破坏借贷平衡与账表一致。

---

## 二、前置检查

调用前先确认应用已安装并启用，避免在表不存在时抛异常：

```php
use App\Apps\CmsproVbank\Services\BankService;
use Illuminate\Support\Facades\Schema;

if (! class_exists(BankService::class)
    || ! Schema::hasTable('app_cmspro_vbank_accounts')) {
    throw new \RuntimeException('虚拟银行应用未安装或未启用');
}

$bank = app(BankService::class);
```

若需要判断「已启用」而非仅「已安装」，请通过框架的 `AppManagerService` 查询应用状态；本应用自身不缓存启用状态。

`manifest.json` 中 `dependencies.app_ids` 为空、`optional_app_ids` 为 `["points", "finance"]`，因此本应用可以独立安装。若你的应用把银行能力作为强依赖，请在自己的 `manifest.json` 中声明 `app_ids: ["cmspro.vbank"]`。

---

## 三、Service 层调用

### 3.1 服务类清单

| 服务 | 获取方式 | 主要职责 |
|------|---------|---------|
| `BankService` | `app(BankService::class)` | 对外统一门面 |
| `SettingsService` | `$bank->settings()` | 参数读取/保存（单例） |
| `WalletService` | `$bank->wallet()` | 资金底座门面（单例） |
| `LedgerService` | `$bank->ledger()` | 复式总账（单例） |
| `CustomerService` | `$bank->customers()` | 客户、KYC |
| `AccountService` | `$bank->accounts()` | 账户、存取、定期 |
| `InterestService` | `$bank->interest()` | 利率、计提、结息 |
| `TransferService` | `$bank->transfers()` | 转账、冲正 |
| `CardService` | `$bank->cards()` | 卡片、账单、分期 |
| `LoanService` | `$bank->loans()` | 信贷全流程 |
| `FxService` | `$bank->fx()` | 币种、牌价、外汇委托 |
| `WealthService` | `$bank->wealth()` | 理财申赎 |
| `TradeService` | `$bank->trade()` | 票据与贸易融资 |
| `RiskService` | `$bank->risk()` | 风控、审计 |
| `BatchService` | `$bank->batch()` | 日终批处理 |
| `ReportService` | `$bank->reports()` | 财务报表 |

### 3.2 BankService 门面公开方法

| 方法 | 签名 | 返回 |
|------|------|------|
| `settings()` | `settings(): SettingsService` | 参数服务 |
| `wallet()` | `wallet(): WalletService` | 资金底座门面 |
| `ledger()` | `ledger(): LedgerService` | 总账服务 |
| `customers()` | `customers(): CustomerService` | 客户服务 |
| `accounts()` | `accounts(): AccountService` | 账户服务 |
| `interest()` | `interest(): InterestService` | 计息服务 |
| `transfers()` | `transfers(): TransferService` | 结算服务 |
| `cards()` / `loans()` / `fx()` / `wealth()` / `trade()` | 无参，返回对应服务 | 领域服务 |
| `risk()` / `batch()` / `reports()` | 无参，返回对应服务 | 领域服务 |
| `demandBalance()` | `demandBalance(int $userId): int` | 该用户活期余额（分） |
| `walletBalance()` | `walletBalance(int $userId): int` | 该用户钱包余额（分，受当前底座影响） |

类常量：`BankService::APP_ID = 'cmspro.vbank'`。

### 3.3 常用领域方法签名

```php
// 客户与 KYC
CustomerService::open(int $userId, array $data = []): Customer
CustomerService::getOrCreate(int $userId, array $data = []): Customer
CustomerService::findByUser(int $userId): ?Customer
CustomerService::audit(int $id, int $kycStatus, int $riskLevel = 1): Customer
CustomerService::updateStatus(int $id, int $status): Customer
CustomerService::assertUsable(Customer $customer): void

// 账户与存款（金额单位：分）
AccountService::openAccount(int $customerId, int $type = 1, string $currency = 'CNY'): Account
AccountService::deposit(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
AccountService::withdraw(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
AccountService::openDeposit(int $userId, int $accountId, int $productId, int $amountFen): Deposit
AccountService::withdrawDeposit(int $userId, int $depositId, bool $early = true): Deposit
AccountService::ownedAccount(int $userId, int $accountId): array // [Customer, Account]

// 资金底座
WalletService::mode(): string
WalletService::driver(): WalletDriver
WalletService::balance(int $userId): int
WalletService::credit(int $userId, int $amountFen, string $description): void
WalletService::debit(int $userId, int $amountFen, string $description): void
WalletService::availableModes(): array
WalletService::switchMode(string $mode, int $operatorId = 0): string

// 复式总账
LedgerService::post(string $type, array $lines, string $summary, int $operatorId = 0, ?string $businessDate = null): LedgerVoucher
LedgerService::reverse(int $voucherId, int $operatorId = 0): LedgerVoucher
LedgerService::balanceOf(string $code): int
LedgerService::trialBalance(): array // ['debit', 'credit', 'balanced']

// 计息
InterestService::setRate(string $date, float $demandRate, int $source = 1, int $operatorId = 0): InterestRate
InterestService::rateFor(string $date): float
InterestService::accrueDaily(string $date): int
InterestService::settleMonth(string $month): array // ['accounts', 'interest']

// 支付结算
TransferService::transfer(int $userId, int $fromAccountId, string $toAccountNo, int $amountFen,
                          string $purpose = '', string $toBankCode = '', int $channel = 2): Transfer
TransferService::reverse(int $transferId, int $operatorId = 0): Transfer

// 报表与批处理
ReportService::balanceSheet(): array
ReportService::income(): array
ReportService::indicators(): array
ReportService::snapshot(string $date): array
BatchService::run(int $runType, string $date, int $operatorId = 0): BatchRun
BatchService::processQueue(): array
BatchService::seedFund(int $amountFen, int $operatorId = 0): InsuranceFund
BatchService::fundBalance(): int
```

### 3.4 调用示例

**示例 1：为当前用户开户并存入仿真资金**

```php
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\BankService;

$bank = app(BankService::class);
$userId = auth('web')->id();

try {
    // 带 cert_no 开户会直接视为 KYC 通过；不带则为待审核
    $customer = $bank->customers()->getOrCreate($userId, [
        'real_name' => '张三',
        'cert_no'   => '110101199001011234',
        'phone'     => '13800000000',
    ]);

    $account = \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)
        ->where('account_type', 1)->firstOrFail();

    // 演示环境：先给客户钱包注入仿真资金（生产环境应走真实充值通道）
    $bank->wallet()->credit($userId, 100000, '积分兑换入账'); // 100000 分 = 1000.00 元

    $txn = $bank->accounts()->deposit($userId, $account->id, 50000, 2, '来自外部应用的存入');
    $balance = $bank->demandBalance($userId); // 50000
} catch (BankException $e) {
    // 业务异常：KYC 未通过、限额、余额不足等
    report($e->getMessage());
}
```

**示例 2：读取报表并触发日切**

```php
$bank = app(\App\Apps\CmsproVbank\Services\BankService::class);

$sheet = $bank->reports()->balanceSheet();
if (! $sheet['balanced']) {
    throw new \RuntimeException('银行账表不平衡，请检查凭证');
}

$batch = $bank->batch()->run(1, gmdate('Y-m-d'), auth('admin')->id());
$summary = json_decode((string) $batch->summary, true); // 执行摘要 JSON
```

**示例 3：在总账中登记一笔借贷平衡凭证**

```php
use App\Apps\CmsproVbank\Services\LedgerService;

$bank->ledger()->post('custom', [
    ['code' => LedgerService::CASH,    'direction' => 1, 'amount' => 1200],
    ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 1200],
], '外部应用注资');
```

`direction`：`1` = 借，`2` = 贷。借方合计必须等于贷方合计，任一分录金额 `<= 0` 或方向非法都会抛出 `BankException` 并整笔拒绝。

---

## 四、钩子扩展点

### 4.1 本应用触发的自定义 Action

| 钩子名 | 触发时机 | 载荷 |
|--------|---------|------|
| `cmspro.vbank.deposit.created` | 用户端存入成功后 | `App\Apps\CmsproVbank\Models\Transaction` 对象 |
| `cmspro.vbank.transfer.created` | 用户端或后台转账成功后 | `App\Apps\CmsproVbank\Models\Transfer` 对象 |

Action 通过 `Controller::hook()` 触发，内部调用 `HookManager::doAction()`；钩子回调抛异常不会影响银行主业务。

### 4.2 监听示例

在其他应用的 `Hooks.php` 中注册（第 4 参务必传自己的 `app_id`）：

```php
use App\Services\HookManager;

class Hooks
{
    private const APP_ID = 'vendor.myapp';

    public function register(HookManager $hooks): void
    {
        $hooks->registerAction('cmspro.vbank.deposit.created', [$this, 'onDeposit'], 10, self::APP_ID);
        $hooks->registerAction('cmspro.vbank.transfer.created', [$this, 'onTransfer'], 10, self::APP_ID);
    }

    public function onDeposit($txn): void
    {
        // $txn->amount 单位为「分」
        \Illuminate\Support\Facades\Log::info('[myapp] 银行存入', [
            'txn_no' => $txn->txn_no,
            'amount_fen' => (int) $txn->amount,
        ]);
    }

    public function onTransfer($transfer): void
    {
        // 同步积分、发通知、写自己的业务表等
    }
}
```

### 4.3 本应用监听的系统钩子

| 钩子 | 类型 | 本应用行为 |
|------|------|-----------|
| `dashboard.stats` | Filter | 追加 `vbank_accounts`、`vbank_pending_risk`、`vbank_queued_withdrawals` |
| `admin.notifications.todos` | Filter | 追加「待处理风控事件」「提款队列待补付」待办 |
| `app.installed` | Action | 保留安装后扩展点（种子初始化由 `Install.php` 完成） |

其他应用可以继续监听这些系统钩子，读取上述统计键或待办 `key`（`cmspro.vbank.risk.pending`、`cmspro.vbank.withdrawal_queue`）。

### 4.4 系统 Filter 返回值约定

`dashboard.stats` 与 `admin.notifications.todos` 的回调必须**返回**修改后的数组，不能只做追加后 `return;`。本应用的 `Hooks::filterDashboardStats()` / `filterTodos()` 已按此约定实现，且在应用未安装（表不存在）时静默返回原值，不会拖垮系统仪表盘。

---

## 五、辅助函数

本应用**未注册任何全局 `helpers.php` 辅助函数**，所有能力以静态工具类或 Service 方法形式提供，避免函数名污染全局命名空间。

`App\Apps\CmsproVbank\Services\Money` 公开静态方法：

| 方法 | 签名 | 说明 |
|------|------|------|
| `format()` | `format(int $fen): string` | 分转元字符串，保留两位小数 |
| `fromYuan()` | `fromYuan(float\|int\|string $yuan): int` | 元转分 |
| `bankersRound()` | `bankersRound(float $value): int` | 银行家舍入（四舍六入、逢五取偶） |
| `dailyInterest()` | `dailyInterest(int $balanceFen, float $annualRate, int $dayBase = 365): float` | 单日利息（未取整） |
| `termInterest()` | `termInterest(int $principalFen, float $annualRate, int $months): float` | 定期整期利息 |
| `daysInterest()` | `daysInterest(int $principalFen, float $annualRate, int $days, int $dayBase = 365): float` | 按天数计息 |
| `number()` | `number(string $prefix): string` | 业务单号，前缀 + UTC 时间 + 随机串 |
| `accountNumber()` | `accountNumber(string $prefix = '6222'): string` | 19 位账号/卡号 |

常量：`Money::SCALE = 100`、`Money::ACCRUAL_SCALE = 10000`。

示例：

```php
use App\Apps\CmsproVbank\Services\Money;

Money::format(12345);                       // "123.45"
Money::fromYuan(12.34);                     // 1234
Money::bankersRound(2.5);                   // 2（逢五取偶）
Money::bankersRound(3.5);                   // 4
Money::dailyInterest(36500, 1.0, 365);     // 1.0 分
```

---

## 六、模型引用

32 个模型均位于 `App\Apps\CmsproVbank\Models\`，全部继承 `App\Models\BaseModel`，时间字段为 `create_time` / `update_time`。

| 分组 | 模型 |
|------|------|
| 核心 | `Customer`、`Wallet`、`Account`、`Currency`、`ExchangeRate` |
| 总账与结算 | `LedgerAccount`、`LedgerVoucher`、`LedgerEntry`、`Transaction`、`Transfer` |
| 存款 | `DepositProduct`、`Deposit`、`InterestRate`、`InterestAccrual`、`WithdrawalQueue`、`InsuranceFund` |
| 卡片 | `Card`、`CreditBill`、`Installment` |
| 信贷 | `LoanProduct`、`Loan`、`LoanRepayment` |
| 财富/外汇/票据 | `WealthProduct`、`WealthHolding`、`WealthOrder`、`FxOrder`、`TradeInstrument` |
| 风控/清算 | `RiskEvent`、`AuditLog`、`ClearingBatch` |
| 批处理/报表 | `BatchRun`、`ReportSnapshot` |

只读查询示例：

```php
use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Transaction;

$accounts = Account::where('customer_id', $customerId)->where('status', 1)->get();
$recent = Transaction::where('account_id', $accountId)
    ->orderBy('id', 'desc')->limit(20)->get();
```

> 模型用于**读**；余额、状态、凭证、队列等**写**操作请一律走 Service 层，否则会绕过风控与总账导致账表失衡。

---

## 七、新增一种资金底座驱动

`WalletService::driver()` 通过 `match ($this->mode())` 选择驱动。当前内置 `internal` / `points` / `finance`。若需接入第四套账本，步骤如下：

1. 在 `Services/Drivers/` 新建类，实现 `Services\Contracts\WalletDriver`：

   ```php
   interface WalletDriver
   {
       public function mode(): string;
       public function available(): bool;
       public function balance(int $userId): int;                     // 返回「分」
       public function credit(int $userId, int $amountFen, string $description): void;
       public function debit(int $userId, int $amountFen, string $description): void;
   }
   ```

2. 在 `WalletService::driver()` 的 `match` 中新增分支；在 `availableModes()` 中加入标签与预检；在 `mode()` 的白名单数组中登记新模式。
3. 在 `manifest.json → config_groups.basic.items` 中为 `ledger_mode` 的 `options` 增加选项，并在 `Config/vbank.php` 补充所需参数键（否则 `SettingsService::save()` 会忽略该键）。
4. `available()` 必须真实反映依赖是否可用（如类/表是否存在），否则后台会误判并允许切换到不可用底座。
5. 余额单位必须与银行一致（**分**）。若外部账本以「元」计，参照 `FinanceWalletDriver` 做 `×100` / `÷100` 换算。
6. 补充应用级测试：至少覆盖 `mode()` 切换、`available()` 预检、`credit/debit` 的余额变化与余额不足异常。

---

## 八、注意事项

| 事项 | 要求 |
|------|------|
| 金额单位 | 所有接口与数据库金额均为「分」；展示时统一用 `Money::format()` |
| 舍入 | 落库一律用 `Money::bankersRound()`，不要在各应用自行 `round()`，否则月末对账会差 1 分 |
| 事务 | 资金写入必须包在 `DB::transaction()` 内；`WalletService` 的驱动内部已有行级锁，嵌套事务使用 savepoint |
| 借贷平衡 | 直接调用 `LedgerService::post()` 时，借方合计必须等于贷方合计，且每行金额 > 0 |
| 数据隔离 | 表名 `app_cmspro_vbank_*`、配置 code `app_cmspro_vbank_*`、视图 `cmspro.vbank::`，不要跨应用直接引用框架表 |
| 用户归属 | 用户端调用必须传当前登录 `user_id`，由 `AccountService::ownedAccount()` 校验归属 |
| 配置缓存 | `SettingsService` 有请求内缓存；同请求内通过 `save()` 改值会同步刷新缓存，跨请求请重新解析服务 |
| 钩子归属 | 注册钩子务必传第 4 参自己的 `app_id`，保证禁用/卸载时可批量摘除 |
| 依赖声明 | 强依赖本应用时在自己 `manifest.json` 的 `dependencies.app_ids` 中声明 `cmspro.vbank` |
| 测试 | 二次开发后运行 `php artisan test app/Apps/CmsproVbank/Tests`，不要绕过项目 `phpunit.xml` |
| 文档同步 | 修改表结构、配置项、接口或钩子后，必须同步更新本应用 `doc/` 下三类文档 |

### HTTP 中间件扩展点

| 中间件 | 挂载位置 | 作用 | 扩展约定 |
|--------|---------|------|---------|
| `Http\Middleware\ForceJsonResponse` | 后台 / 用户 / 前台三组 API | 路由执行前补 `Accept: application/json`，使 `$request->validate()` 失败恒返回 422 JSON | 新增 API 路由组时务必一并挂载；不要改用 `postJson()` 规避 302 问题 |
| `Http\Middleware\EnsureVbankPermission` | 后台 API 的 11 个业务域分组 | 按 manifest 权限码调用 `AdminUser::hasPermission()` 兜底，拒绝返回 40101 / HTTP 403 | 新增后台路由必须归入某个已声明权限码的分组；新增权限码需同步 `manifest.json`、菜单与前端 `data-permission` |

应用级中间件只在 `ServiceProvider::registerRoutes()` 中注册，不修改框架 `bootstrap/app.php` 或 `app/Http/Kernel.php`。若二次开发新增中间件，同样放在应用 `Http/Middleware/` 下，为保持白名单隔离，不要改动框架全局中间件栈。

### 增量数据库变更

v1.0.1 起，任何表结构变更须同时交付：Laravel 增量迁移（`hasColumn()` / `hasTable()` 幂等 + `down()` 可逆）、`sql/migrations/` 下的 MySQL 升级脚本、`sql/rollback/` 下的回滚脚本，并在 `Install::DEPRECATED_FILES` 登记被删除或重命名的文件。全新安装的建表迁移与 `V1_0_0__init_bank_schema.sql` 也要同步补上新列，避免「升级」与「新装」两条路径结构不一致。

### 已知边界

- 仿真环境不含真实支付通道、征信对接与监管报送；跨行清算、外汇牌价、理财产品均为站内模拟数据。
- 存款保障基金处置在整个存续期只做一次，一旦执行不可撤销。
- 切换资金底座不自动迁移存量钱包余额，需人工做迁移与对账。
- 负利率模式下，若月末结息结果为负数，`LedgerService::post()` 会拒绝金额非正的分录；需要负利率场景时请先做专项适配。

---

## 九、版本与更新日志

| 版本 | 日期 | 更新人 | 说明 |
|------|------|--------|------|
| 1.0.0 | 2026-11-08 | 开发团队 | 初始版本：Service 门面、资金底座契约、自定义 Action 钩子、金额工具与扩展约束 |
| 1.0.1 | 2026-11-09 | 开发团队 | 补充 HTTP 中间件扩展点、权限码分组约定与增量迁移规范 |
