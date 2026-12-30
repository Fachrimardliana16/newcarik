<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Splaner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kalender agenda — perilaku mengikuti Google Calendar.
 *
 * Yang ditiru dari Splanner/Google Calendar:
 *  - tombol "Hari ini", panah bulan sebelum/berikut, judul bulan;
 *  - dua tampilan: BULAN (grid 7 kolom) dan DAFTAR (schedule, dikelompokkan
 *    per tanggal seperti tampilan Schedule di Google Calendar);
 *  - hari ini ditandai lingkaran penuh;
 *  - tiap sel menampilkan maksimal 2 agenda dengan penanda "+N" bila lebih;
 *  - agenda yang berasal dari surat undangan diberi warna berbeda.
 *
 * Semua dihitung di server (tanpa library JS) agar tetap ringan di ponsel.
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $tampilan = $request->query('tampilan') === 'daftar' ? 'daftar' : 'bulan';

        $bulan = max(1, min(12, $bulan));
        $tahun = max(2000, min(2100, $tahun));

        $cursor = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $awal = $cursor->copy()->startOfMonth();
        $akhir = $cursor->copy()->endOfMonth();

        // Agendas: milik sendiri, ATAU agenda yang tertaut surat masuk dan
        // pengguna termasuk penerima/tembusannya.
        $agenda = Splaner::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhereHas('suratMasuk', function ($s) use ($user) {
                        $s->where('tujuan_user_id', $user->id);
                    });
            })
            ->whereBetween('start_time', [$awal, $akhir->copy()->endOfDay()])
            ->orderBy('start_time')
            ->get();

        $perHari = $agenda->groupBy(fn (Splaner $a) => Carbon::parse($a->start_time)->format('Y-m-d'));

        // Tampilan daftar: hanya tanggal yang ada agendanya, urut naik.
        $daftarAgenda = $perHari->sortKeys();

        // Grid bulan: mulai Senin, cukup 5 atau 6 minggu (tidak dipaksa 42).
        $gridAwal = $awal->copy()->startOfWeek(Carbon::MONDAY);
        $gridAkhir = $akhir->copy()->endOfWeek(Carbon::SUNDAY);

        $minggu = [];
        $hari = $gridAwal->copy();

        while ($hari->lte($gridAkhir)) {
            $minggu[] = [
                'tanggal' => $hari->copy(),
                'dalam_bulan' => $hari->month === $bulan,
                'hari_ini' => $hari->isToday(),
            ];
            $hari->addDay();
        }

        $totalAgenda = $agenda->count();
        $selesaiAgenda = $agenda->where('status', 'Selesai')->count();

        return view('panel.kalender', [
            'panel' => $request->attributes->get('carik.panel', 'app'),
            'agendaFlat' => $agenda->sortBy('start_time')->values(),
            'agendaStats' => [
                'total' => $totalAgenda,
                'selesai' => $selesaiAgenda,
                'belum' => $totalAgenda - $selesaiAgenda,
            ],
            'tampilan' => $tampilan,
            'cursor' => $cursor,
            'minggu' => $minggu,
            'agendaPerHari' => $perHari,
            'daftarAgenda' => $daftarAgenda,
            'prev' => $cursor->copy()->subMonth(),
            'next' => $cursor->copy()->addMonth(),
        ]);
    }
}
