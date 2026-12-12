<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\KlasifikasiArsip;
use App\Models\Splaner;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\SettingsService;
use App\Support\DocumentVisibility;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor CSV untuk daftar panel.
 *
 * Filter dan batas visibilitas memakai sumber yang sama seperti daftar di layar
 * (DocumentVisibility), jadi ekspor tidak bisa dipakai untuk melihat naskah
 * unit lain.
 */
class ExportController extends Controller
{
    public function suratMasuk(Request $request): StreamedResponse
    {
        $rows = SuratMasuk::query()
            ->tap(fn ($q) => DocumentVisibility::scope($q, $request->user()))
            ->latest()
            ->get();

        return $this->csv('surat-masuk-'.now()->format('Ymd-His').'.csv',
            ['Nomor', 'Tanggal', 'Pengirim', 'Perihal', 'Tahap'],
            $rows->map(fn (SuratMasuk $r) => [
                $r->nomor_surat,
                optional($r->tanggal_surat)->format('Y-m-d'),
                $r->pengirim,
                $r->perihal,
                $r->statusSurat->nama ?? '',
            ]));
    }

    public function suratKeluar(Request $request): StreamedResponse
    {
        $rows = SuratKeluar::query()
            ->tap(fn ($q) => DocumentVisibility::scope($q, $request->user()))
            ->latest()
            ->get();

        return $this->csv('surat-keluar-'.now()->format('Ymd-His').'.csv',
            ['Nomor', 'Tanggal', 'Tujuan', 'Perihal', 'Tahap', 'Ditandatangani'],
            $rows->map(fn (SuratKeluar $r) => [
                $r->nomor_surat,
                optional($r->tanggal_surat)->format('Y-m-d'),
                $r->tujuan,
                $r->perihal,
                $r->statusSurat->nama ?? '',
                $r->signed_at?->format('Y-m-d H:i') ?? '',
            ]));
    }

    public function splaner(Request $request): StreamedResponse
    {
        $rows = Splaner::query()->where('user_id', $request->user()->id)->orderBy('start_time')->get();

        return $this->csv('agenda-'.now()->format('Ymd-His').'.csv',
            ['Kegiatan', 'Mulai', 'Selesai', 'Lokasi', 'Status'],
            $rows->map(fn (Splaner $r) => [
                $r->title,
                optional($r->start_time)->format('Y-m-d H:i'),
                optional($r->end_time)->format('Y-m-d H:i'),
                $r->location,
                $r->status,
            ]));
    }

    /**
     * Rekap arsip per klasifikasi — dasar laporan retensi.
     */
    public function rekapArsip(Request $request): StreamedResponse
    {
        $rows = KlasifikasiArsip::query()->withCount('suratMasuks', 'suratKeluars')->get();

        return $this->csv('rekap-arsip-'.now()->format('Ymd-His').'.csv',
            ['Kode', 'Klasifikasi', 'Retensi Aktif', 'Retensi Inaktif', 'Surat Masuk', 'Surat Keluar'],
            $rows->map(fn (KlasifikasiArsip $k) => [
                $k->kode, $k->nama, $k->retensi_aktif, $k->retensi_inaktif,
                $k->surat_masuks_count, $k->surat_keluars_count,
            ]));
    }

    /**
     * @param  array<int, string>  $header
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
