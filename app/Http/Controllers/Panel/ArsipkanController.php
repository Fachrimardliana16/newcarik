<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\ArsipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArsipkanController extends Controller
{
    public function store(Request $request, string $resource, int $record): RedirectResponse
    {
        abort_unless($request->user()->can('create_arsip'), 403);

        if ($resource === 'surat-masuk') {
            $surat = SuratMasuk::findOrFail($record);
            $this->authorize('view', $surat);
            $arsip = ArsipService::arsipkanSuratMasuk($surat);
        } else {
            $surat = SuratKeluar::findOrFail($record);
            $this->authorize('view', $surat);
            $arsip = ArsipService::arsipkanSuratKeluar($surat);
        }

        if (! $arsip) {
            return back()->withErrors([
                'arsip' => 'Hanya naskah yang sudah legal/final (surat keluar bertanda tangan TTE, surat masuk berstatus Selesai) yang dapat diarsipkan.',
            ]);
        }

        return back()->with('status', 'Naskah berhasil diarsipkan.');
    }
}
