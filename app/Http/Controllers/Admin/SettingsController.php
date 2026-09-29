<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(SettingsService $settings): View
    {
        return view('admin.settings.edit', [
            'values' => collect($settings->definitions())->keys()->mapWithKeys(fn (string $k) => [str_replace('.', '_', $k) => $settings->get($k)])->all(),
        ]);
    }

    public function update(SettingsRequest $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validated();
        $changed = $settings->update(collect($data)->mapWithKeys(fn ($v, $k) => [preg_replace('/_/', '.', $k, 1) => $v])->all(), $request->user());

        return back()->with('status', $changed > 0 ? "Đã lưu {$changed} thay đổi." : 'Không có thay đổi nào.');
    }
}
