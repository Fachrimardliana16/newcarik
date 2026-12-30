<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\BukuTamu;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Impor & verifikasi massal Buku Tamu.
 *
 * Menggantikan aksi Filament yang dulu memakai phpoffice/phpspreadsheet
 * (branch 1.x EOL dengan beberapa CVE). Bentuknya sengaja CSV saja: tidak ada
 * dependensi baru, tidak ada parser berat, dan staf bisa menyiapkan berkasnya
 * dari Excel/Google Sheets dengan "Simpan sebagai CSV".
 */
class BukuTamuController extends Controller
{
    private const COLUMNS = ['nama_lengkap', 'instansi_asal', 'no_hp', 'nama_tujuan', 'keperluan'];

    /**
     * Halaman impor & verifikasi massal.
     */
    public function form(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        return view('panel.buku-tamu-impor', [
            'panel' => $request->attributes->get('carik.panel', 'admin'),
        ]);
    }

    /**
     * Unduh template CSV kosong supaya nama kolomnya pasti cocok.
     */
    public function template(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS);
            fputcsv($out, ['Budi Santoso', 'PT Contoh', '08123456789', 'Kepala Bagian 1', 'Menyerahkan proposal']);
            fclose($out);
        }, 'template-buku-tamu.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Impor CSV. Baris yang gagal dilaporkan, bukan menggagalkan seluruh berkas.
     */
    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('berkas')->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors(['berkas' => 'Berkas tidak bisa dibaca.']);
        }

        $header = fgetcsv($handle);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header ?: []);

        $missing = array_diff(self::COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);

            return back()->withErrors([
                'berkas' => 'Kolom wajib tidak ada: '.implode(', ', $missing),
            ]);
        }

        $index = array_flip($header);
        $masuk = 0;
        $gagal = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $nama = trim((string) ($row[$index['nama_lengkap']] ?? ''));
            $tujuan = trim((string) ($row[$index['nama_tujuan']] ?? ''));
            $keperluan = trim((string) ($row[$index['keperluan']] ?? ''));

            if ($nama === '' || $tujuan === '' || $keperluan === '') {
                $gagal[] = $nama !== '' ? $nama : 'baris tanpa nama';

                continue;
            }

            BukuTamu::create([
                'nama_lengkap' => $nama,
                'instansi_asal' => trim((string) ($row[$index['instansi_asal']] ?? '')),
                'no_hp' => trim((string) ($row[$index['no_hp']] ?? '')),
                'nama_tujuan' => $tujuan,
                'tujuan_user_id' => self::matchUser($tujuan),
                'keperluan' => $keperluan,
                'waktu_kunjungan' => now(),
                'status' => 'Menunggu',
            ]);

            $masuk++;
        }

        fclose($handle);

        // Isi buku tamu adalah PII: yang dicatat hanya jumlahnya.
        Log::info('BukuTamu import', ['masuk' => $masuk, 'gagal' => count($gagal)]);

        $pesan = "{$masuk} baris diimpor.".(count($gagal) ? ' '.count($gagal).' baris dilewati (nama/tujuan/keperluan kosong).' : '');

        return back()->with('status', $pesan);
    }

    /**
     * Tandai beberapa tamu sebagai selesai/ditolak sekaligus.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'status' => ['required', 'in:Menunggu,Diterima,Selesai,Ditolak'],
        ]);

        $jumlah = BukuTamu::whereIn('id', $request->input('ids'))
            ->update(['status' => $request->string('status')]);

        return back()->with('status', "{$jumlah} data buku tamu diperbarui.");
    }

    /**
     * Cocokkan nama tujuan dengan pengguna, tanpa pola LIKE (cegah wildcard).
     */
    private static function matchUser(string $name): ?int
    {
        if ($name === '') {
            return null;
        }

        return User::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id');
    }
}
