<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Notulensi;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Alur notulensi: Draft -> Pending Approval -> Approved -> Forwarded.
 *
 * Dulu tahap ini tidak punya jalur di UI sama sekali; notulensi berhenti
 * selamanya di Draft.
 */
class NotulensiController extends Controller
{
    /** Ajukan untuk persetujuan (Draft -> Pending Approval). */
    public function submit(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Draft') {
            return back()->withErrors(['notulensi' => 'Hanya notulensi berstatus Draft yang bisa diajukan.']);
        }

        $record->update(['status' => 'Pending Approval']);

        return back()->with('status', 'Notulensi diajukan untuk persetujuan.');
    }

    /** Setujui (Pending Approval -> Approved). */
    public function approve(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Pending Approval') {
            return back()->withErrors(['notulensi' => 'Hanya notulensi yang menunggu persetujuan yang bisa disetujui.']);
        }

        $record->update([
            'status' => 'Approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($record->notulis) {
            Notify::send([$record->notulis], 'Notulensi disetujui',
                "Notulensi \"{$record->agenda}\" telah disetujui.", 'success',
                route('panel.'.($request->attributes->get('carik.panel', 'app')).'.resource.show',
                    ['resource' => 'notulensi', 'record' => $record->id]));
        }

        return back()->with('status', 'Notulensi disetujui.');
    }

    /** Tolak (Pending Approval -> Rejected). */
    public function reject(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Pending Approval') {
            return back()->withErrors(['notulensi' => 'Hanya notulensi yang menunggu persetujuan yang bisa ditolak.']);
        }

        $record->update(['status' => 'Rejected', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

        return back()->with('status', 'Notulensi ditolak.');
    }

    /**
     * Teruskan ke peserta (Approved -> Forwarded).
     */
    public function forward(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Approved') {
            return back()->withErrors(['notulensi' => 'Notulensi harus disetujui sebelum diteruskan.']);
        }

        // Kolom `peserta` di-cast array di model, jadi bisa berupa array atau
        // string. Tangani keduanya; jika array, tiap entri masih bisa berisi
        // beberapa nama yang dipisah koma.
        $mentah = $record->peserta;

        if (is_array($mentah)) {
            $mentah = implode("\n", $mentah);
        }

        $peserta = collect(preg_split('/[\n,;]+/', (string) $mentah) ?: [])
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->values();

        // PENTING: where() dengan closure kosong tidak menambah syarat apa pun,
        // sehingga query mengembalikan SELURUH pengguna. Tanpa penjaga ini,
        // notulensi tanpa daftar peserta diteruskan ke semua orang.
        $pengguna = $peserta->isEmpty()
            ? collect()
            : \App\Models\User::query()
                ->where(function ($q) use ($peserta) {
                    foreach ($peserta as $nama) {
                        $q->orWhereRaw('lower(name) = ?', [mb_strtolower($nama)]);
                    }
                })
                ->get();

        foreach ($pengguna as $u) {
            $record->sharedUsers()->syncWithoutDetaching([$u->id]);
        }

        $record->update(['status' => 'Forwarded']);

        return back()->with('status', 'Notulensi diteruskan ke '.$pengguna->count().' peserta.');
    }
}
