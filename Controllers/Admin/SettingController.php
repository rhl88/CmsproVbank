<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台系统设置
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class SettingController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.settings.index');
    }

    public function show(): mixed
    {
        return $this->attempt(fn () => $this->ok(['settings' => $this->bank->settings()->all(), 'modes' => $this->bank->wallet()->availableModes(), 'mode' => $this->bank->wallet()->mode()]));
    }

    public function save(Request $request): mixed
    {
        $data = $request->all(); return $this->attempt(function () use ($data) { if (isset($data['ledger_mode']) && $data['ledger_mode'] !== $this->bank->wallet()->mode()) { $this->bank->wallet()->switchMode((string) $data['ledger_mode'], $this->adminId()); unset($data['ledger_mode']); } $saved = $this->bank->settings()->save($data, $this->adminId()); return $this->ok(['saved' => $saved], '设置已保存'); });
    }

    public function walletModes(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->wallet()->availableModes()));
    }

}
