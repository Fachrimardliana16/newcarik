<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan perusahaan (nama, logo, warna aksen) tanpa panel Filament.
 */
class SettingsController extends Controller
{
    private const KEYS = ['company_name', 'company_address', 'company_phone', 'company_email', 'logo_light', 'logo_dark', 'favicon', 'primary_color'];

    public function edit(): View
    {
        abort_unless(request()->user()->hasAnyRole(['super_admin', 'admin']), 403);

        return view('panel.settings', [
            'panel' => request()->attributes->get('carik.panel', 'admin'),
            'values' => CompanySetting::query()->whereIn('key', self::KEYS)->pluck('value', 'key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{3,8}$/'],
        ]);

        foreach ($data as $key => $value) {
            SettingsService::set($key, $value);
        }

        return back()->with('status', 'Pengaturan perusahaan disimpan.');
    }
}
