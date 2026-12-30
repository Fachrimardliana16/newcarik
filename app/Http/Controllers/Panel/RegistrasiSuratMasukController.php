<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\DocumentVisibility;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi & registrasi surat masuk dari formulir publik.
 * Formulir publik hanya mencatat antrean "Menunggu Verifikasi"; TU/Sekretaris
 * menetapkan nomor agenda resmi, tujuan, dan status Diterima.
 */
class RegistrasiSuratMasukController extends Controller
{
    public function store(Request $request, SuratMasuk $record): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can('create_surat::masuk') || DocumentVisibility::seesEverything($user) || $user->hasRole('sekretaris'),
            403,
            'Hanya sekretaris/TU yang dapat meregistrasi surat masuk publik.'
        );

        if ($record->status !== 'Menunggu Verifikasi') {
            return back()->withErrors(['registrasi' => 'Surat ini sudah diregistrasi atau bukan antrean verifikasi.']);
        }

        $data = $request->validate([
            'tujuan_user_id' => ['nullable', 'exists:users,id'],
            'nomor_agenda' => ['nullable', 'string', 'max:255'],
        ]);

        $tujuanId = $data['tujuan_user_id']
            ?? User::whereHas('roles', fn ($q) => $q->where('name', 'direktur'))->orderBy('id')->value('id')
            ?? $user->id;

        $tahapReview = StatusSurat::whereRaw('lower(nama) = ?', ['review'])->value('id');

        DB::transaction(function () use ($record, $data, $tujuanId, $user, $tahapReview) {
            $agenda = $data['nomor_agenda'] ?? null;

            if (! $agenda) {
                $base = 'AG-'.now()->format('Ymd').'-';
                $urut = 1;

                do {
                    $calon = $base.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
                    $urut++;
                } while (SuratMasuk::where('nomor_agenda', $calon)->exists());

                $agenda = $calon;
            }

            $record->forceFill([
                'nomor_agenda' => $agenda,
                'tanggal_diterima' => now()->toDateString(),
                'tujuan_user_id' => $tujuanId,
                'status' => 'Diterima',
                'status_surat_id' => $tahapReview ?? $record->status_surat_id,
                'updated_by' => $user->id,
            ]);
            $record->saveQuietly();

            ApprovalHistory::catat($record, 'diregistrasi', $user, [
                'catatan' => 'Verifikasi surat masuk publik oleh '.$user->name,
                'to_status_id' => $tahapReview,
            ]);
        });

        $tujuan = User::find($tujuanId);

        if ($tujuan) {
            $panel = (string) $request->attributes->get('carik.panel', 'app');
            Notify::send($tujuan, 'Surat Masuk Baru',
                "Surat **{$record->nomor_surat}** telah diverifikasi dan ditujukan kepada Anda.", 'success',
                route("panel.{$panel}.resource.show", ['surat-masuk', $record->id]));
        }

        $panel = (string) $request->attributes->get('carik.panel', 'app');

        return redirect()
            ->route("panel.{$panel}.resource.show", ['surat-masuk', $record->id])
            ->with('status', 'Surat masuk publik berhasil diregistrasi.');
    }
}
