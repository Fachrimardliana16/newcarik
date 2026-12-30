<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Splaner;
use App\Models\SuratMasuk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Undangan menjadi agenda.
 *
 * Surat masuk yang berisi undangan rapat/kegiatan sering harus dicatat dua
 * kali: sebagai surat, lalu sebagai agenda. Di sini sekretaris atau direktur
 * dapat mengubah surat masuk menjadi agenda kalender dalam satu langkah, dan
 * agenda itu tetap tertaut ke surat aslinya.
 */
class UndanganController extends Controller
{
    /** Form pratinjau agenda dari surat masuk. */
    public function form(\Illuminate\Http\Request $request, SuratMasuk $record): \Illuminate\View\View
    {
        $this->authorize('view', $record);

        return view('panel.undangan-form', [
            'surat' => $record,
            'panel' => $request->attributes->get('carik.panel', 'app'),
        ]);
    }

    /** Simpan surat masuk menjadi agenda kalender. */
    public function simpan(Request $request, SuratMasuk $record): RedirectResponse
    {
        $this->authorize('view', $record);

        abort_unless(
            \App\Support\DocumentVisibility::seesEverything($request->user())
                || $request->user()->hasRole('sekretaris'),
            403,
            'Hanya sekretaris atau direksi yang dapat menjadwalkan surat menjadi agenda.'
        );

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'mulai' => ['required', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'tempat' => ['nullable', 'string', 'max:180'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'prioritas' => ['nullable', 'in:Rendah,Normal,Tinggi,Mendesak'],
        ]);

        $panel = (string) $request->attributes->get('carik.panel', 'app');

        // end_time wajib oleh skema; undangan sering hanya mencantumkan jam mulai.
        $selesai = $data['selesai'] ?? \Illuminate\Support\Carbon::parse($data['mulai'])->addHour()->toDateTimeString();

        $agenda = Splaner::create([
            'title' => $data['judul'],
            'start_time' => $data['mulai'],
            'end_time' => $selesai,
            'location' => $data['tempat'] ?? null,
            'description' => $data['keterangan'] ?? null,
            'surat_masuk_id' => $record->id,
            'kategori' => 'Undangan',
            'prioritas' => $data['prioritas'] ?? 'Normal',
            'status' => 'Dijadwalkan',
            'user_id' => $request->user()?->id,
            'created_by' => $request->user()?->id,
        ]);

        \App\Models\ApprovalHistory::catat($record, 'dijadwalkan', $request->user(), [
            'catatan' => 'Dijadikan agenda kalender: '.$agenda->title,
        ]);

        return redirect()
            ->route("panel.{$panel}.kalender")
            ->with('status', 'Surat dijadwalkan sebagai agenda kalender.');
    }
}
