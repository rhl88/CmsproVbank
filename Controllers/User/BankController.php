<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use App\Apps\CmsproVbank\Services\BankInstitutionService;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户中心开设银行
 *
 * 用户可提交开设申请、撤销待审申请、查看本人名下机构并维护品牌资料；
 * 所有查询与写操作均由服务层按会话 user_id 强制隔离，禁止客户端伪造归属。
 */
class BankController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.banks.index');
    }

    public function overview(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->banks()->overview($this->userId())));
    }

    public function list(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->banks()->publicBanks()));
    }

    public function store(Request $request): mixed
    {
        $data = array_merge(
            $request->only(['short_name', 'intro', 'logo', 'remark']),
            $this->requireFields($request, ['bank_code', 'bank_name', 'capital', 'contact_name', 'contact_phone'])
        );

        return $this->attempt(function () use ($data) {
            $application = $this->bank->banks()->submit($this->userId(), $data);
            $this->hook('cmspro.vbank.bank.application.submitted', $application);

            return $this->ok($application, '开设申请已提交，请等待后台审批');
        });
    }

    public function cancel(int $id): mixed
    {
        return $this->attempt(function () use ($id) {
            $application = $this->bank->banks()->cancel($this->userId(), $id);
            $this->hook('cmspro.vbank.bank.application.cancelled', $application);

            return $this->ok($application, '开设申请已撤销');
        });
    }

    /**
     * 银行经营面板：仅机构所有者本人可查看。
     */
    public function console(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->banks()->console($this->userId(), $id)));
    }

    /**
     * 所有者维护资料：字段白名单由 BankInstitutionService::PROFILE_FIELDS 统一定义。
     */
    public function update(Request $request, int $id): mixed
    {
        $data = array_merge(
            $request->only(BankInstitutionService::PROFILE_FIELDS),
            $this->requireFields($request, ['short_name'])
        );

        return $this->attempt(fn () => $this->ok(
            $this->bank->banks()->updateProfile($this->userId(), $id, $data),
            '银行资料已更新'
        ));
    }
}
