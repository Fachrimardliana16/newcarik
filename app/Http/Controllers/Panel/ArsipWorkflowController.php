<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\ArsipPeminjaman;
use App\Services\FileEncryptionService;
use App\Support\DocumentVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Alur penyusutan arsip sesuai JRA (pindah inaktif, usul musnah, pemusnahan
 * dengan berita acara, penyerahan arsip permanen) dan peminjaman arsip inaktif.
 */
class ArsipWorkflowController extends Controller
{
    public function pindahInaktif(Request $request, Arsip $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $data = $request->validate([
            'rak' => ['nullable', 'string', 'max:100'],
            'boks' => ['nullable', 'string', 'max:100'],
            'lokasi_fisik' => ['nullable', 'string', 'max:255'],
        ]);

        if ($record->status_arsip !== 'Aktif') {
            return back()->withErrors(['arsip' => 'Hanya arsip berstatus Aktif yang dapat dipindahkan ke inaktif.']);
        }

        $record->update(array_filter([
            'status_arsip' => 'Inaktif',
            'dipindahkan_pada' => now(),
            'rak' => $data['rak'] ?? null,
            'boks' => $data['boks'] ?? null,
            'lokasi_fisik' => $data['lokasi_fisik'] ?? null,
        ], fn ($v) => $v !== null));

        return back()->with('status', 'Arsip dipindahkan ke status Inaktif.');
    }

    public function usulMusnah(Request $request, Arsip $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status_arsip !== 'Inaktif') {
            return back()->withErrors(['arsip' => 'Arsip harus berstatus Inaktif sebelum diusulkan musnah.']);
        }

        $nasib = $record->klasifikasiArsip?->jadwalRetensiArsip?->keterangan_penyusutan
            ?? $record->klasifikasiArsip?->nasib_akhir;

        if ($nasib && ! str_contains(strtolower((string) $nasib), 'musnah')) {
            return back()->withErrors(['arsip' => 'JRA klasifikasi ini tidak berakhir Musnah; gunakan penyerahan arsip permanen.']);
        }

        $record->update(['status_arsip' => 'Usul Musnah']);

        return back()->with('status', 'Arsip diusulkan untuk dimusnahkan.');
    }

    public function musnahkan(Request $request, Arsip $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status_arsip !== 'Usul Musnah') {
            return back()->withErrors(['arsip' => 'Hanya arsip berstatus Usul Musnah yang dapat dimusnahkan.']);
        }

        $data = $request->validate([
            'berita_acara_nomor' => ['required', 'string', 'max:255'],
            'berita_acara_tanggal' => ['required', 'date'],
            'berita_acara_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $record->update([
            'status_arsip' => 'Musnah',
            'musnah_pada' => now(),
            'berita_acara_nomor' => $data['berita_acara_nomor'],
            'berita_acara_tanggal' => $data['berita_acara_tanggal'],
            'berita_acara_catatan' => $data['berita_acara_catatan'] ?? null,
        ]);

        return back()->with('status', 'Arsip dimusnahkan dan berita acara tercatat.');
    }

    public function serahkan(Request $request, Arsip $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if (! in_array($record->status_arsip, ['Inaktif', 'Usul Musnah'], true)) {
            return back()->withErrors(['arsip' => 'Arsip harus berstatus Inaktif sebelum diserahkan sebagai arsip permanen.']);
        }

        $nasib = $record->klasifikasiArsip?->jadwalRetensiArsip?->keterangan_penyusutan
            ?? $record->klasifikasiArsip?->nasib_akhir;

        if ($nasib && ! str_contains(strtolower((string) $nasib), 'permanen')) {
            return back()->withErrors(['arsip' => 'JRA klasifikasi ini tidak berakhir Permanen.']);
        }

        $data = $request->validate([
            'berita_acara_nomor' => ['required', 'string', 'max:255'],
            'berita_acara_tanggal' => ['required', 'date'],
            'berita_acara_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $record->update([
            'status_arsip' => 'Permanen',
            'diserahkan_pada' => now(),
            'berita_acara_nomor' => $data['berita_acara_nomor'],
            'berita_acara_tanggal' => $data['berita_acara_tanggal'],
            'berita_acara_catatan' => $data['berita_acara_catatan'] ?? null,
        ]);

        return back()->with('status', 'Arsip permanen diserahkan dan berita acara tercatat.');
    }

    public function pinjam(Request $request, Arsip $record): RedirectResponse
    {
        $this->authorize('view', $record);

        if ($record->status_arsip !== 'Inaktif') {
            return back()->withErrors(['arsip' => 'Hanya arsip berstatus Inaktif yang dapat dipinjam.']);
        }

        if ($record->peminjamans()->where('status', 'Dipinjam')->exists()) {
            return back()->withErrors(['arsip' => 'Arsip ini sedang dipinjam dan belum dikembalikan.']);
        }

        $data = $request->validate([
            'keperluan' => ['required', 'string', 'max:1000'],
            'tanggal_pinjam' => ['required', 'date'],
            'rencana_kembali' => ['nullable', 'date', 'after_or_equal:tanggal_pinjam'],
        ]);

        $record->peminjamans()->create([
            'peminjam_id' => $request->user()->id,
            'keperluan' => $data['keperluan'],
            'tanggal_pinjam' => $data['tanggal_pinjam'],
            'rencana_kembali' => $data['rencana_kembali'] ?? null,
            'status' => 'Dipinjam',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Peminjaman arsip dicatat.');
    }

    public function kembalikan(Request $request, ArsipPeminjaman $record): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            (int) $record->peminjam_id === (int) $user->id
                || DocumentVisibility::seesEverything($user)
                || $user->can('update_arsip'),
            403,
            'Hanya peminjam atau pengelola arsip yang dapat mencatat pengembalian.'
        );

        if ($record->status !== 'Dipinjam') {
            return back()->withErrors(['arsip' => 'Peminjaman ini sudah dikembalikan.']);
        }

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        $record->update([
            'status' => 'Dikembalikan',
            'tanggal_kembali' => now()->toDateString(),
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('status', 'Pengembalian arsip dicatat.');
    }

    /**
     * Ekspor paket arsip: manifest metadata + checksum + berkas asli (terdekripsi).
     */
    public function eksporPaket(Request $request, Arsip $record)
    {
        $this->authorize('view', $record);

        $record->load(['klasifikasiArsip', 'suratMasuk', 'suratKeluar', 'notaDinas', 'peminjamans.peminjam']);
        $source = $record->suratMasuk ?? $record->suratKeluar ?? $record->notaDinas;
        $filePath = $record->file_path ?: $source?->file_path;
        $content = $filePath ? FileEncryptionService::decrypt($filePath) : null;
        $checksumSekarang = $content !== null ? hash('sha256', $content) : null;

        $manifest = [
            'nomor_arsip' => $record->nomor_arsip,
            'nama_berkas' => $record->nama_berkas,
            'klasifikasi' => [
                'kode' => $record->klasifikasiArsip?->kode,
                'nama' => $record->klasifikasiArsip?->nama,
            ],
            'tingkat_perkembangan' => $record->tingkat_perkembangan,
            'sifat_arsip' => $record->sifat_arsip,
            'status_arsip' => $record->status_arsip,
            'fase_retensi' => $record->fase_retensi,
            'tanggal_cipta' => optional($record->tanggal_cipta)->toDateString(),
            'lokasi_fisik' => [
                'lokasi' => $record->lokasi_fisik,
                'rak' => $record->rak,
                'boks' => $record->boks,
            ],
            'penyusutan' => [
                'dipindahkan_pada' => optional($record->dipindahkan_pada)->toDateTimeString(),
                'musnah_pada' => optional($record->musnah_pada)->toDateTimeString(),
                'diserahkan_pada' => optional($record->diserahkan_pada)->toDateTimeString(),
                'berita_acara_nomor' => $record->berita_acara_nomor,
                'berita_acara_tanggal' => optional($record->berita_acara_tanggal)->toDateString(),
                'berita_acara_catatan' => $record->berita_acara_catatan,
            ],
            'checksum_tersimpan' => $record->checksum,
            'checksum_berkas' => $checksumSekarang,
            'checksum_terverifikasi' => $record->checksum && $checksumSekarang
                ? hash_equals((string) $record->checksum, $checksumSekarang)
                : null,
            'berkas' => $content !== null ? [
                'nama' => $source?->original_name ?: ($record->nomor_arsip.'.bin'),
                'mime' => $source?->mime_type,
                'ukuran' => strlen($content),
            ] : null,
            'peminjaman' => $record->peminjamans->map(fn ($p) => [
                'peminjam' => $p->peminjam?->name,
                'keperluan' => $p->keperluan,
                'tanggal_pinjam' => optional($p->tanggal_pinjam)->toDateString(),
                'tanggal_kembali' => optional($p->tanggal_kembali)->toDateString(),
                'status' => $p->status,
            ])->all(),
            'diekspor_pada' => now()->toDateTimeString(),
            'diekspor_oleh' => $request->user()->name,
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'arsip');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        if ($content !== null) {
            $zip->addFromString('berkas/'.basename($manifest['berkas']['nama']), $content);
        }
        $zip->close();
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        $nama = preg_replace('/[^A-Za-z0-9._-]/', '-', 'paket-arsip-'.$record->nomor_arsip).'.zip';

        return response($bytes)
            ->header('Content-Type', 'application/zip')
            ->header('Content-Disposition', 'attachment; filename="'.$nama.'"')
            ->header('Cache-Control', 'no-store, private');
    }
}
