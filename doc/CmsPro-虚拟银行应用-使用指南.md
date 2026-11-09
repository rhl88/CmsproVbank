# 虚拟银行应用 · 使用指南

> 版本：1.1.14 | 更新日期：2026-11-10
> 应用版本：1.1.14 | 应用 ID：`cmspro.vbank`
> 官方文档：https://www.cmspro.cn/apps/cmspro.vbank

> 本指南帮助开发者与站点管理员安装、配置、运行和验证虚拟银行应用。

---

## 一、环境要求

| 项目 | 要求 |
|------|------|
| PHP | >= 8.3 |
| CmsPro | >= 5.0.0 |
| 数据库 | MySQL 5.7+ / MariaDB 10.3+（应用级测试使用 SQLite `:memory:`） |
| Web 服务器 | Nginx / Apache（需支持 URL 重写） |
| 必需依赖 | 无 |
| 可选依赖 | Points 应用（积分钱包底座）、Finance 应用（多币种账户底座） |

> 金额单位说明：后台所有金额输入框、接口参数、数据库字段一律以**分**为单位。例如输入 `100000` 表示 `1000.00` 元；利率输入框填百分比数值，`1.83` 表示年利率 `1.83%`。

---

## 二、安装

### 2.1 通过后台应用市场安装

1. 进入「后台 → 应用管理 → 应用市场」，搜索「虚拟银行」或直接安装 `cmspro.vbank` 应用包。
2. 点击安装，系统会自动调用 `Install::install()`：
   - 执行 `Migrations/` 下 10 组幂等迁移（8 组建表 + 1 组增量补列 + 1 组机构层建表），创建 34 张 `app_cmspro_vbank_*` 表；
   - 按 `manifest.json` 同步 2 个配置组、24 个配置项；
   - 写入会计科目、币种牌价、存贷款/理财产品种子数据，并幂等生成 `OFFICIAL` 内置官方银行；
   - 注入银行实收资本（默认 `100000000000` 分，即 10 亿元仿真资本）。
3. 安装完成后在应用列表确认状态为「已启用」。

### 2.2 本地/开发环境安装

```bash
# 在 CMSPRO 项目根目录执行（不要直接执行 php artisan migrate 扫描应用目录）
php artisan app:install cmspro.vbank
```

应用迁移不在 Laravel 默认扫描路径，由 `Install::runMigrations()` 逐个 `require + up()` 兜底，并把已执行迁移名写入框架 `migrations` 表，避免重复执行。

### 2.3 验证安装

| 检查项 | 期望结果 | 核对方式 |
|--------|---------|---------|
| 业务表 | 34 张 `app_cmspro_vbank_*` 表存在（含 `banks`、`bank_applications`） | 数据库表清单 |
| 官方银行 | `app_cmspro_vbank_banks` 有 `bank_code='OFFICIAL'`、`status=2` 的记录 | 后台「银行机构」列表 |
| 会计科目 | `app_cmspro_vbank_ledger_accounts` 有 12 条 | SQL 查询 |
| 实收资本 | `3001` 科目余额等于 `bank_capital`，且与 `1001` 库存现金相等 | 后台「财务报表 → 资产负债表」 |
| 币种 | 5 条，CNY 为 `is_base=1` | 后台「财富与外汇 → 币种」 |
| 产品 | 存款 5 / 贷款 3 / 理财 2 条 | 后台对应列表页 |
| 当日利率 | `app_cmspro_vbank_interest_rates` 有当日记录 | 前台「利率汇率」页 |
| 后台菜单 | 「虚拟银行」父菜单 + 14 个子菜单（含银行机构、开设审批） | 后台侧边栏 |
| 用户中心菜单 | 「我的银行」父菜单 + 7 个子菜单（含开设银行） | 用户中心侧边栏 |
| 前台路由 | 3 个公开页面可匿名访问 | 浏览器访问 |

> 若需要以 SQL 方式预建表（如 CI 环境），可执行 `sql/migrations/V1_0_0__init_bank_schema.sql`；全量回滚脚本为 `sql/rollback/R1_0_0__drop_bank_schema.sql`，**执行回滚前必须先备份**。

### 2.4 从 v1.0.0 升级到 v1.0.1

本次升级为**增量补列 + 代码整改**，不涉及业务数据迁移，推荐按以下顺序操作：

1. 备份数据库（`mysqldump` 至少覆盖全部 `app_cmspro_vbank_*` 表）与应用目录。
2. 通过后台「应用管理 → 虚拟银行 → 升级」触发安装器 `Install::upgrade('1.0.0', '1.0.1')`；安装器会先按 `DEPRECATED_FILES` 清理废弃文件，再执行 `Migrations/2026_11_09_000001_add_status_to_app_cmspro_vbank_tables.php`。该迁移用 `Schema::hasColumn()` 判断，可重复执行。
3. 升级后核对三张表的 `status` 列均已存在且默认值为 1：

   ```sql
   SELECT TABLE_NAME, COLUMN_DEFAULT FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'status'
      AND TABLE_NAME IN ('app_cmspro_vbank_ledger_entries',
                         'app_cmspro_vbank_interest_rates',
                         'app_cmspro_vbank_audit_logs');
   ```

4. 若不便走安装器，可在**已备份且确认列不存在**的前提下手工执行 `sql/migrations/V1_0_1__add_status_columns.sql`；回退用 `sql/rollback/R1_0_1__drop_status_columns.sql`（会丢弃 `status` 列数据）。
5. 升级不覆盖管理员已保存的配置 `value`；配置结构按 `manifest.json` 三向同步。

> 全新安装无需执行 v1.0.1 增量脚本：`V1_0_0__init_bank_schema.sql` 与 8 组建表迁移已直接建出 `status` 列。

### 2.5 从 v1.0.1 升级到 v1.1.0

本次升级为**新增机构层两张表 + 新功能代码**，不修改任何既有业务表、不迁移存量数据：

1. 备份数据库（`mysqldump` 至少覆盖全部 `app_cmspro_vbank_*` 表）与应用目录。
2. 通过后台「应用管理 → 虚拟银行 → 升级」触发 `Install::upgrade('1.0.1', '1.1.0')`：安装器按 `DEPRECATED_FILES`（本版为空）清理废弃文件 → 执行 `Migrations/2026_11_10_000001_create_app_cmspro_vbank_bank_institution_tables.php` → 配置三向同步（保留管理员已设 value）→ 幂等种子生成 `OFFICIAL` 官方银行。
3. 升级后核对：

   ```sql
   SELECT TABLE_NAME FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME IN ('app_cmspro_vbank_banks', 'app_cmspro_vbank_bank_applications');
   SELECT bank_code, status FROM app_cmspro_vbank_banks WHERE bank_code = 'OFFICIAL';
   ```

4. 若不便走安装器，可在**已备份且确认表不存在**的前提下手工执行 `sql/migrations/V1_1_0__add_bank_institution_tables.sql`；回退用 `sql/rollback/R1_1_0__drop_bank_institution_tables.sql`（会永久删除全部机构与申请数据，不可恢复）。
5. 全新安装无需增量脚本：`V1_0_0__init_bank_schema.sql` 基线已同步包含这两张表。

> 升级后旧数据不受影响：原有客户、账户、总账、报表全部继续使用统一账本；新机构仅增加「准入 / 归属 / 品牌 / 生命周期」维度。

### 2.6 从 v1.1.7 升级到 v1.1.8

本次升级为**账户表新增 `bank_id` 字段**（记录账户所属银行），属于结构变更：

1. 备份数据库，至少覆盖 `app_cmspro_vbank_accounts`。
2. 通过后台「应用管理 → 虚拟银行 → 升级」触发 `Install::upgrade()`：安装器执行 `Migrations/2026_11_11_000001_add_bank_id_to_app_cmspro_vbank_accounts.php`，新增列并回填存量账户。
3. 升级后核对：

   ```sql
   SELECT bank_id, COUNT(*) FROM app_cmspro_vbank_accounts GROUP BY bank_id;
   ```

   存量账户应全部指向官方银行（`banks.bank_code = 'OFFICIAL'` 的 id）。

4. 若不便走安装器，可手工执行 `sql/migrations/V1_1_8__add_bank_id_to_accounts.sql`；回退用 `sql/rollback/R1_1_8__drop_bank_id_from_accounts.sql`（会丢失账户与银行的归属关系）。
5. 全新安装无需增量脚本：`V1_0_0__init_bank_schema.sql` 基线与建表迁移已直接包含 `bank_id`。

> 归属规则：开户时由 `AccountService::currentBankId()` 取官方银行的真实主键写入，不硬编码 `1`。存量账户统一回填为官方银行；后续若需按用户开设的银行分流，需在开户入口增加银行选择并传入 `bank_id`。

---

## 三、后台配置

### 3.1 资金底座切换（关键配置）

进入「虚拟银行 → 系统设置」，在「资金底座」下拉框选择：

| 选项 | 说明 | 前提 |
|------|------|------|
| 独立账本（内置钱包） | 默认。钱包余额记在应用自有 `wallets` 表，完全独立 | 无 |
| 积分钱包（Points 应用） | 复用 Points 积分账户，1 积分 = 1 分 | 需安装 Points 应用并在「积分类型」下拉框中选择目标类型 |
| 多币种账户（Finance 应用） | 复用 Finance 余额，元⇄分按 100 换算 | 需安装 Finance 应用并在「资金类型」下拉框中选择目标类型 |

「资金底座」是表单内的一个下拉框，三种模式都会列出；依赖未安装的模式在下拉项中标注「（不可用：依赖应用未安装）」。保存时后端会再次校验可用性，目标依赖不可用时切换会被明确拒绝，不会静默降级。

> 注意：切换底座只改变**客户钱包**落在哪套账里，银行内部的存款负债、总账、计息、报表口径不变。若站点已有存量余额，切换前应先做数据迁移与对账，否则可能出现钱包余额「看起来归零」的错觉。

### 3.2 主要参数

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `bank_capital` | `100000000000` | 银行实收资本（分），仅安装时注入一次 |
| `insurance_limit` | `50000000` | 每位存款人保障上限（分） |
| `single_limit` | `100000000000` | 单笔交易限额（分），0 表示不限 |
| `daily_limit` | `500000000000` | 单日累计限额（分），0 表示不限 |
| `aml_threshold` | `5000000000` | 大额交易报告阈值（分） |
| `interest_day_base` | `365` | 年计息天数 |
| `demand_annual_rate` | `1.83` | 活期年利率（%） |
| `allow_negative_rate` | `1` | 是否允许负利率（利率钳制范围 -1%～8%） |
| `batch_enabled` | `1` | 关闭后后台手动触发日切/月结会被拒绝 |
| `transfer_fee_rate` | `1.00` | 跨行转账手续费率（‰） |
| `credit_apr` | `18.25` | 信用卡透支年利率（%） |
| `bank_apply_enabled` | `1` | 是否开放用户申请开设银行；关闭后用户端只能查看已有申请，不影响管理员官方直开 |
| `bank_min_capital` | `100000000` | 最低申报注册资本（分），默认 100 万元 |
| `bank_max_per_user` | `3` | 同一用户可拥有的未注销银行机构数上限 |

配置项由 `SettingsService` 优先读 `config_items`，未安装或数据库不可用时回退到 `Config/vbank.php`。升级时只同步配置结构，**绝不覆盖管理员已保存的 value**。

> **表单名称（v1.1.1）**：设置页每一项的中文名称与说明取自 `config_items.name` / `config_items.tips`，来源是 `manifest.json → config_groups.items[].title` / `.tips`，由 `SettingsService::meta()` 一次性提供给前端；不再在页面上显示 `ledger_mode`、`bank_capital` 之类的英文配置键。若 `config_items` 记录缺失，名称会回退为配置键本身，页面仍可正常保存。修改 manifest 中的 `title` 并升级后，设置页名称会自动同步，无需改前端代码。

### 3.3 开设银行参数（v1.1.0）

三项参数位于「银行基础设置」组，改动即时生效（同一请求内直接改库时需调用 `SettingsService::flush()` 清缓存）：

- 关闭 `bank_apply_enabled` 后，用户中心的申请表单仍可打开，但提交会返回「当前未开放用户申请开设银行」；后台官方直开不受影响。
- `bank_min_capital` 只约束**用户申请**；管理员官方直开的注册资本由管理员自行核定。
- `bank_max_per_user` 统计未注销（`status != 4`）的机构数；此外系统恒定限制同一用户只能有**一条待审申请**。

---

## 四、功能验证

### 4.1 后台管理端

| 页面 URL | 验证要点 |
|----------|---------|
| `/admin/cmspro/vbank/dashboard` | 账户数、风控待处理数、提款队列数、试算平衡状态 |
| `/admin/cmspro/vbank/customers` | 开户、KYC 审核、冻结/解冻、黑名单 |
| `/admin/cmspro/vbank/accounts` | 账户列表、状态变更、总账科目与凭证 |
| `/admin/cmspro/vbank/deposits` | 存款产品、存单、基准利率覆盖 |
| `/admin/cmspro/vbank/transactions` | 交易流水、转账、冲正、清算批次、提款队列 |
| `/admin/cmspro/vbank/cards` | 发卡、消费、账单、还款、分期 |
| `/admin/cmspro/vbank/loans` | 贷款产品、申请、审批、放款、还款计划、还款 |
| `/admin/cmspro/vbank/markets` | 理财产品、币种牌价、外汇委托、票据、保障基金 |
| `/admin/cmspro/vbank/risks` | 风控事件处置、审计日志 |
| `/admin/cmspro/vbank/reports` | 资产负债表（统计卡 + 科目余额明细）、损益表（收支结构占比条）、监管指标（参考线 + 阈值着色）、报表快照；1366px 及以上双列并排 |
| `/admin/cmspro/vbank/batches` | 手动触发 6 类批处理、查看执行摘要与失败原因 |
| `/admin/cmspro/vbank/settings` | 24 项参数（中文名称 + 中文提示）、资金底座切换 |
| `/admin/cmspro/vbank/banks` | 银行机构名录、官方开设银行、状态变更（筹建/营业中/暂停/注销） |
| `/admin/cmspro/vbank/bank-applications` | 待审申请列表、审批通过（生成机构）、驳回（必填意见） |

### 4.2 用户中心端

| 页面 URL | 验证要点 |
|----------|---------|
| `/user/cmspro/vbank/overview` | 钱包余额、活期余额、定期合计、近期交易 |
| `/user/cmspro/vbank/accounts` | 开户、存入、取出、定期开立/支取 |
| `/user/cmspro/vbank/transactions` | 本人交易明细、行内/跨行转账 |
| `/user/cmspro/vbank/cards` | 申请卡片、消费、账单还款、分期 |
| `/user/cmspro/vbank/loans` | 贷款申请、还款计划、还款 |
| `/user/cmspro/vbank/markets` | 理财申购/赎回、汇率查询、外汇委托、票据申请 |
| `/user/cmspro/vbank/banks` | 我的银行、我的申请、提交/撤销开设申请、维护本人机构资料 |

> 用户端账户类查询在控制器内强制以当前登录用户的 `customer_id` 过滤；机构类查询与写操作以会话 `user_id` 为准，并在 `BankInstitutionService::updateProfile()` / `cancel()` 中再次校验归属。直接传入他人 ID 会被覆盖或拒绝。

### 4.3 前台展示端

| 页面 URL | 内容 |
|----------|------|
| `/cmspro/vbank` | 银行概览、业务介绍、公开数据摘要、营业中的银行机构名录 |
| `/cmspro/vbank/rates` | 历史活期基准利率与外汇牌价 |
| `/cmspro/vbank/products` | 在售存款、贷款、理财产品 |

### 4.4 前台公开 API

| 方法 | URL | 返回内容 |
|------|-----|---------|
| GET | `/api/cmspro/vbank/rates` | 最近 30 条利率 + 有效汇率牌价 |
| GET | `/api/cmspro/vbank/products` | 在售存款/贷款/理财产品 |
| GET | `/api/cmspro/vbank/summary` | 客户数、账户数、当日活期利率 |
| GET | `/api/cmspro/vbank/banks` | 营业中银行机构名单（代码、名称、类型、注册资本、简介、开业日期）与总数，支持 `keyword` / `per_page` |

统一响应格式：`{"code":0,"message":"success","data":{...},"timestamp":...}`；业务异常为 `code=40001`，未预期异常为 `code=50001`。公开接口带 `throttle:60,1` 限流，且不返回任何客户明细。

---

## 五、核心业务流程

### 5.1 存入与取出

```mermaid
sequenceDiagram
    participant U as 客户钱包
    participant B as 虚拟银行
    participant L as 复式总账
    participant Q as 提款队列
    U->>B: 存入 amount（分）
    B->>L: 借 1001 库存现金 / 贷 2001 吸收存款
    B-->>U: 活期余额增加
    U->>B: 取出 amount（分）
    B->>L: 借 2001 吸收存款 amount
    alt 现金足额
        B->>L: 贷 1001 库存现金 amount
        B-->>U: 钱包即时入账 amount
    else 现金不足
        B->>L: 贷 1001 库存现金 payable
        B->>L: 贷 2003 应付待付提款 queued
        B->>Q: 登记排队金额 queued
        B-->>U: 钱包即时入账 payable
    end
```

规则要点：

- 存款在银行账上是**银行欠客户的钱**（吸收存款负债），受存款保障基金保护。
- 现金判断一律以「本次记账前」的 `1001` 库存现金余额为准；排队金额从离开活期余额起不再计息。
- 排队款按申请先后补付，补付时先同业拆入（`1001` 借 / `2004` 贷）再冲销待付负债（`2003` 借 / `1001` 贷）。

### 5.2 计息与定期

| 场景 | 口径 |
|------|------|
| 活期 | 按每日终余额逐日计提，日利率 = 年利率 ÷ `interest_day_base`；月末汇总精确值后只取整一次（银行家舍入） |
| 定期到期 | 本金 × 锁定年利率 × 月数 ÷ 12，一次付息 |
| 定期提前支取 | 改按存期内逐日活期利率计息，当天开当天取不计息 |
| 封禁客户 | `customer.status != 1` 期间不计息 |
| 年结清退 | 所有在计息定期按首尾两天都算的日数结息，本息回活期后全额退回钱包 |
| 基准利率 | 每日围绕 2% 均值回归小幅浮动，钳制在 -1%～8%，可由管理员覆盖 |

### 5.3 日终批处理

| 类型 | `run_type` | 作业 |
|------|-----------|------|
| 日切 | 1 | 逐日计息、生成清算批次、重置当日累计交易额 |
| 月结 | 2 | 活期结息、信用卡账单、贷款逾期检查、报表快照 |
| 年结 | 3 | 存款清退 + 报表快照 |
| 清退 | 4 | 定期结息 + 活期全额退回钱包 |
| 队列补付 | 5 | 同业拆入后补付提款队列 |
| 保障处置 | 6 | 按同一时刻快照分配存款保障基金，**整个存续期只做一次** |

每次执行在 `app_cmspro_vbank_batch_runs` 留痕：执行编号、类型、账务日、开始/结束时间、状态（1 运行中 / 2 成功 / 3 失败）、执行摘要 JSON 或失败原因，并写入审计日志。

### 5.4 开设银行（v1.1.0）

```mermaid
flowchart LR
    A["管理员官方直开"] --> C["银行机构 banks<br/>bank_type=1 / source=1 / owner=0"]
    B["用户提交申请<br/>bank_applications status=1"] --> D{"后台审批"}
    D -->|通过| E["事务内生成机构<br/>bank_type=2 / source=2 / owner=申请人"]
    D -->|驳回| F["status=3 + 审批意见"]
    B -->|申请人撤销| G["status=4"]
    E --> H["回写 application.bank_id / status=2"]
    C --> I["公开名录仅展示 status=2"]
    E --> I
```

操作顺序与规则：

1. **官方直开**：后台「银行机构 → 官方开设银行」，填写机构代码（3~16 位大写字母/数字、以字母开头）、银行全称（2~50 字符且全局唯一）、注册资本等，提交后立即生成机构，状态可直接设为「营业中」。
2. **用户申请**：用户中心「开设银行」填写同样资料并补负责人与联系电话，注册资本不得低于 `bank_min_capital`；提交后状态为「待审」。同一用户只能有一条待审申请。
3. **后台审批**：管理员在「开设审批」点击表格行选中申请，再点「审批通过」或「驳回」。通过时事务内二次校验代码/名称唯一性、生成机构并回写 `bank_id`；驳回必须填写意见。已处理的申请不可重复审批，申请人也能在审批前自行撤销。
4. **生命周期与资料**：管理员可把机构改为筹建 / 营业中 / 暂停营业 / 已注销（注销为终态）；机构所有者只能在用户中心维护简称、简介、标识、联系人与备注，**不能**改代码、全称、注册资本、状态或归属。
5. **展示**：仅「营业中」机构出现在前台银行机构名录；后台通知中心与仪表盘会显示待审申请数量。

> 所有关键动作写入 `app_cmspro_vbank_audit_logs`（`module='bank'`），并触发 `cmspro.vbank.bank.*` 自定义 Action 钩子供其他应用扩展。所有机构共用同一套总账与资金底座，注册资本只是准入登记信息。

---

## 六、测试与验证

```bash
cd <CMSPRO 项目根目录>
php artisan test app/Apps/CmsproVbank/Tests
```

- 必须使用项目根目录的 `phpunit.xml`（`DB_CONNECTION=sqlite`、`DB_DATABASE=:memory:`），**不要**使用 `phpunit --no-configuration` 绕过配置。
- 测试基类 `Tests/Feature/VbankTestCase.php` 通过 `RefreshDatabase` + `Install::install()` 幂等建表，并手动注册应用 `ServiceProvider` 以加载路由与视图。
- 当前基线：17 个测试文件（含 1 个基类）、140 个用例、1361 个断言，全部通过；其中 `SecurityRegressionTest` 17 例覆盖权限码、强制 JSON、普通 `post()` 非 3xx、四类写接口验证与卸载可逆，`BankInstitutionTest` 20 例覆盖开设银行全闭环，`SettingsLabelTest` 3 例覆盖设置项中文名称、manifest 一致性与缺失兜底。
- 框架全量回归：`php artisan test` → 341 个用例、1052 个断言，全部通过。
- 若需全量语法检查：对 `app/Apps/CmsproVbank/` 下所有 PHP 文件执行 `php -l`（当前 142 个文件全部通过）。

---

## 七、卸载验证

在后台「应用管理」卸载 `cmspro.vbank`，或直接调用 `Install::uninstall()`。卸载后核对：

| 检查项 | 期望结果 |
|--------|---------|
| 业务表 | 34 张 `app_cmspro_vbank_*` 表全部删除（含机构层两张表，逆序 `dropIfExists`） |
| 配置项 | `config_items` 中 `app_cmspro_vbank_%` 全部清除 |
| 配置组 | `config_groups` 中 `app_id='cmspro.vbank'` 全部清除 |
| 菜单 | 后台/用户中心/前台菜单项全部移除 |
| 钩子 | 以第 4 参 `app_id` 注册的钩子被批量摘除 |
| 框架文件 | 无任何改动 |

> 卸载会**删除全部银行数据**。生产环境执行前请先备份数据库，或改用「禁用」保留数据。

---

## 八、目录结构

```
CmsproVbank/
├── manifest.json                  # 应用声明（菜单/配置组/权限/路由/依赖）
├── ServiceProvider.php            # 服务提供者（三终端路由/视图/单例/钩子）
├── Install.php                    # 安装/卸载/升级（迁移兜底+配置三向同步+种子）
├── Hooks.php                      # 系统 Filter / Action 注册
├── Config/vbank.php               # 默认参数兜底（apps.cmspro.vbank）
├── Routes/                        # admin / admin_api / user / user_api / home / home_api
├── Controllers/                   # Controller 基类 + Admin/User/Home/HomeApi 共 22 个控制器
├── Services/                      # 23 个服务类 + Contracts/ + Drivers/（含 BankInstitutionService）
├── Models/                        # 34 个 Eloquent 模型（含 Bank / BankApplication）
├── Http/Middleware/               # ForceJsonResponse / EnsureVbankPermission
├── Migrations/                    # 10 组幂等迁移（8 组建表 + 1 组补列 + 1 组机构层建表）
├── Views/                         # 后台 14 + 用户中心 7 + 前台 3 共 24 个 Blade 页面
├── Tests/                         # Unit + Feature 共 17 个文件、140 个用例
├── sql/
│   ├── migrations/V1_0_0__init_bank_schema.sql   # MySQL 全量建表基线（34 张表）
│   ├── migrations/V1_0_1__add_status_columns.sql # v1.0.1 增量升级脚本
│   ├── migrations/V1_1_0__add_bank_institution_tables.sql # v1.1.0 增量升级脚本
│   ├── rollback/R1_0_0__drop_bank_schema.sql    # 全量回滚脚本
│   ├── rollback/R1_0_1__drop_status_columns.sql # v1.0.1 增量回滚脚本
│   └── rollback/R1_1_0__drop_bank_institution_tables.sql # v1.1.0 增量回滚脚本
├── doc/                           # 三类应用文档
├── Assets/                        # 静态资源预留
└── Console/                       # 命令预留
```

---

## 九、常见问题

**Q：安装后前台页面能打开，但所有接口返回「数据表不存在」？**
A：应用迁移由 `Install::runMigrations()` 兜底执行。请确认是通过后台安装流程启用的，而不是直接把目录拷进 `app/Apps/`。可重新点击「安装/升级」或手动执行 `sql/migrations/V1_0_0__init_bank_schema.sql`；从 v1.0.0 升级则见 2.4 节。

**Q：为什么客户存入时提示「钱包余额不足」？**
A：资金底座默认是「独立账本」，钱包余额在应用自有 `wallets` 表中，初始为 0。需先通过该底座的充值途径给客户钱包入账，或在测试/演示环境中用 `WalletService::credit()` 注入仿真资金。切换到 Points / Finance 底座后，钱包余额会改读对应应用的账户。

**Q：切换资金底座后，原来的余额去哪了？**
A：三套底座是互相独立的账本。切换只改变后续读写目标，不会自动迁移存量余额。生产环境切换前必须停机做余额迁移与对账。

**Q：取出时提示「部分进入提款队列」，钱什么时候到账？**
A：银行库存现金不足时，未付部分按申请先后排队。管理员在「日终批处理」执行类型 5「队列补付」（或调用 `BatchService::processQueue()`）后，同业拆入资金并补付到钱包。排队期间该金额不再计息。

**Q：为什么月末利息和「余额 × 日利率 × 天数」手算差 1 分？**
A：逐日利息按放大 10000 倍的整数累计，月末汇总后只做一次银行家舍入（四舍六入、逢五取偶），不是逐日取整相加；另外封禁客户当日不计息。

**Q：日终批处理点不动？**
A：检查「系统设置 → 允许日终批处理」是否为开启；关闭时 `BatchService::run()` 会直接抛出「日终批处理已在后台关闭」。

**Q：存款保障基金可以处置多次吗？**
A：**不可以**。`disposeInsuranceFund()` 检测到任一 `disposed=1` 的记录即拒绝，整个应用存续期只处置一次。

**Q：测试报「SQLITE 不支持 ALTER TABLE COMMENT」？**
A：迁移已对非 SQLite 驱动做条件判断；若仍报错，请确认没有绕过 `Install::install()` 手工执行迁移，且使用的是项目根目录的 `phpunit.xml`。

**Q：用户提交开设申请时提示「已有待审的开设申请」？**
A：系统限定同一用户同时只能有一条待审申请。请先在「用户中心 → 开设银行 → 我的开设申请」撤销，或等待管理员审批。机构数量达到 `bank_max_per_user` 时同样不能再申请。

**Q：审批通过后，新银行的存款、利率、总账是独立的吗？**
A：**不是**。v1.1.0 的机构层只负责准入、归属、状态与品牌，所有机构共用同一套复式总账、资金底座、利率与报表；注册资本仅为登记信息，不进入总账。若需要按银行隔离账本与资金池，需按《扩展指南》「已知边界」做二次开发。

**Q：为什么前台名录看不到某家银行？**
A：公开名录只展示 `status=2`（营业中）机构；筹建、暂停营业、已注销机构不会展示，也不会返回联系人、所有者或审批信息。

---

## 十、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-08 | 初始版本，交付三终端、全业务模块、SQL 升级/回滚脚本与应用级测试 |
| 1.0.1 | 2026-11-09 | 验收整改：强制 JSON 与权限中间件、设置/开户参数白名单、三终端视图与交互规范、批处理分批、三表补 `status`、增量迁移与 SQL 升级/回滚脚本、17 个回归用例 |
| 1.1.0 | 2026-11-10 | 新增开设银行：官方直开 + 用户申请审批闭环、机构状态机与资料维护、公开名录、3 项参数、2.5 节升级步骤、5.4 节业务流程、增量迁移与 SQL 升级/回滚脚本、20 个新测试用例 |
| 1.1.1 | 2026-11-10 | 修复设置页表单项显示英文配置键：中文名称/提示改由 `SettingsService::meta()` 从 `config_items` 提供，表单加转义与窄屏适配；补充 3.2 节说明与 `SettingsLabelTest` 3 例 |
| 1.1.2 | 2026-11-10 | 重构后台财务报表页：三个报表改双列网格（不再纵向堆叠），资产负债表/损益/监管指标改为统计卡 + 科目明细表 + 进度条 + 占比条；金额按亿元/万元/元自适应并保留精确元值；监管指标加参考线与阈值着色；修复窄屏横向溢出 |
| 1.1.3 | 2026-11-10 | 资金底座改为下拉框：三个模式合并进设置表单，依赖未安装的模式标注不可用；修复禁用选项导致 `ledger_mode` 不随表单提交的问题 |
| 1.1.4 | 2026-11-10 | 「积分类型」「资金类型」由手填 ID 改为下拉框：选项实时取自 Points / Finance 应用的真实数据，目标应用未安装时降级为空选项且不阻断设置页 |
| 1.1.5 | 2026-11-10 | 开设银行审批列表「申请人」列改为显示用户名，鼠标悬停显示昵称；昵称为空时退回显示用户名，不出现空提示 |
| 1.1.6 | 2026-11-10 | 「我的账户」列表新增行内操作列，可直接对当前行账户存入/取出/开立定期，提前支取填存单 ID；顶部工具栏按钮移除，开户入口保留 |
| 1.1.7 | 2026-11-10 | 「我的账户」双击任意行可查看该账号完整详情（币种、冻结金额、透支额度、当日累计交易额、所属网点等），弹窗只读展示 |
| 1.1.8 | 2026-11-10 | 账户新增所属银行归属：开户时写入官方银行 id，列表新增「所属银行」列；「类型」列由数字改为中文（个人活期/定期/对公结算等）。升级需执行 V1_1_8 脚本或后台升级 |
| 1.1.9 | 2026-11-10 | 「我的账户」操作列新增「转账」，可直接对当前账户发起行内或跨行汇款；收款行代码留空为行内转账（免手续费），填写则按跨行汇款收取手续费 |
| 1.1.10 | 2026-11-10 | 用户端卡片列表「类型」由数字改为中文（借记卡/信用卡）；「状态」改用卡片语义映射（未激活/正常/挂失/冻结/注销） |
| 1.1.11 | 2026-11-10 | 卡片列表新增操作列：消费直接对当前卡扣款；「账单」弹出该卡账单列表，可在弹窗内还款或分期；顶部工具栏仅保留申请发卡 |
| 1.1.12 | 2026-11-10 | 贷款列表新增操作列：还款自动带入并锁定当前贷款；「还款计划」只读展示按期本金/利息/状态。五级分类由数字改为中文；状态映射改用贷款语义（申请中/审批通过/已放款/正常还款/逾期/已结清/核销） |
| 1.1.14 | 2026-11-10 | 银行经营与开户归属 + 后台银行操作列：用户端银行卡片新增「经营面板」（本行客户/账户/存贷/交易统计）；开户可指定营业中银行（账户归属打通）；后台银行列表新增操作列（详情/状态/资料）并新增管理员维护资料接口 |
| 1.1.13 | 2026-11-10 | 理财产品列表新增操作列（申购/持仓）；持仓接口支持按 product_id 筛选（须与 customer_id 同时生效） |
