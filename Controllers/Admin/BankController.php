<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use App\Apps\CmsproVbank\Services\BankInstitutionService;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台银行机构与开设审批
 *
 * 官方直开与用户申请审批共用 BankInstitutionService；控制器只做参数白名单、
 * 必填校验、业务调用与统一响应，审批状态机与并发保护全部在服务层。
 */
class BankController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.banks.index');
    }

    public function applicationsPage(): mixed
    {
        return $this->page('Admin.banks.applications');
    }

    public function stats(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->banks()->stats()));
    }

    public function list(Request $request): mixed
    {
        $params = $request->only(['keyword', 'status', 'bank_type', 'source', 'per_page']);

        return $this->attempt(fn () => $this->layui($this->bank->banks()->list($params)));
    }

    public function show(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->banks()->find($id)));
    }

    /**
     * 管理员官方直开银行：只接收显式白名单字段，机构类型与归属由服务层强制。
     */
    public function store(Request $request): mixed
    {
        $data = array_merge(
            $request->only(['short_name', 'intro', 'logo', 'remark', 'status', 'contact_name', 'contact_phone']),
            $this->requireFields($request, ['bank_code', 'bank_name', 'capital'])
        );

        return $this->attempt(function () use ($data) {
            $bank = $this->bank->banks()->createOfficial($data, $this->adminId());
            $this->hook('cmspro.vbank.bank.created', $bank);

            return $this->ok($bank, '银行机构已开设');
        });
    }

    public function updateStatus(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']);

        return $this->attempt(fn () => $this->ok(
            $this->bank->banks()->updateStatus($id, (int) $data['status'], $this->adminId()),
            '银行机构状态已更新'
        ));
    }

    /**
     * 管理员维护机构资料：白名单由 BankInstitutionService::PROFILE_FIELDS 统一定义。
     */
    public function update(Request $request, int $id): mixed
    {
        $data = $request->only(BankInstitutionService::PROFILE_FIELDS);

        return $this->attempt(fn () => $this->ok(
            $this->bank->banks()->adminUpdate($id, $data, $this->adminId()),
            '银行机构资料已更新'
        ));
    }

    public function applications(Request $request): mixed
    {
        $params = $request->only(['keyword', 'status', 'user_id', 'per_page']);

        return $this->attempt(fn () => $this->layui($this->bank->banks()->applications($params)));
    }

    public function approve(Request $request, int $id): mixed
    {
        $data = $request->only(['remark']);

        return $this->attempt(function () use ($id, $data) {
            $bank = $this->bank->banks()->approve($id, $this->adminId(), (string) ($data['remark'] ?? ''));
            $this->hook('cmspro.vbank.bank.application.approved', $bank);

            return $this->ok($bank, '审批通过，已生成银行机构');
        });
    }

    public function reject(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['remark']);

        return $this->attempt(function () use ($id, $data) {
            $application = $this->bank->banks()->reject($id, $this->adminId(), (string) $data['remark']);
            $this->hook('cmspro.vbank.bank.application.rejected', $application);

            return $this->ok($application, '已驳回开设申请');
        });
    }
}
