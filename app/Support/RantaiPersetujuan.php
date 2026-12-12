<?php

namespace App\Support;

use App\Models\Unit;
use App\Models\User;

/**
 * Rantai persetujuan naskah yang diturunkan dari POHON UNIT, bukan dari daftar
 * peran yang ditulis mati.
 *
 * Sebelumnya `ApprovalChain::ACTORS` berisi daftar peran tetap per tahap,
 * sehingga rantai tidak tahu siapa atasan siapa: staf di Sub Bagian 1 dan
 * kepala sub bagian di Sub Bagian 3 dianggap setara. Alur yang diminta adalah
 * struktural —
 *
 *     staff → kepala sub bagian → kepala bagian → direktur
 *
 * dan aturan itu harus muncul sendiri dari bagan organisasi, bukan dari
 * pencocokan nama peran. Karena itu jalur dihitung dari `units.parent_id`.
 *
 * ATURAN KERAS: staf tidak pernah bisa melompat ke direktur. Naik hanya satu
 * jenjang per langkah — selalu ke atasan berikutnya pada jalur.
 */
class RantaiPersetujuan
{
    /** Peran yang sesuai untuk tiap jenjang unit. */
    private const PERAN_JENJANG = [
        'sub_departement' => 'kepala_sub_bagian',
        'departement' => 'kepala_bagian',
        'unit_cabang' => 'kepala_cabang',
        'seksi' => 'kepala_seksi',
        'direksi' => 'direktur',
    ];

    /** Urutan peringkat untuk memilih pejabat cadangan. */
    private const PERINGKAT = [
        'direktur' => 100, 'kepala_bagian' => 80, 'kepala_cabang' => 70,
        'kepala_sub_bagian' => 60, 'kepala_unit' => 50, 'kepala_seksi' => 40,
        'sekretaris' => 35, 'admin' => 30, 'staff' => 10,
    ];

    /**
     * Jalur persetujuan untuk seorang pengaju: atasan terdekat lebih dulu,
     * direktur di ujung.
     *
     * @return array<int, array{user_id: int, nama: string, jabatan: string, unit: string|null, jenjang: string}>
     */
    public static function jalurUntuk(User $pengaju): array
    {
        $jalur = [];
        $unit = $pengaju->unit;

        if (! $unit) {
            return self::puncak($pengaju);
        }

        // Bila pengaju adalah KEPALA unitnya sendiri, jalur dimulai dari unit
        // induk — bukan dari unit sendiri (itu akan menghasilkan bawahan).
        $mulai = self::kepalaDariUnit($pengaju, $unit) ? $unit->parent : $unit;

        $sekarang = $mulai;

        while ($sekarang) {
            $pejabat = self::pejabatUnit($sekarang, $pengaju);

            if ($pejabat && ! collect($jalur)->contains('user_id', $pejabat->id)) {
                $jalur[] = self::bentuk($pejabat, $sekarang);
            }

            // Direksi adalah puncak; cabang melapor langsung ke direksi.
            if ($sekarang->type === Unit::TYPE_DIREKSI) {
                break;
            }

            if ($sekarang->type === Unit::TYPE_UNIT_CABANG) {
                $direksi = Unit::query()->where('type', Unit::TYPE_DIREKSI)->first();

                if ($direksi) {
                    $pejabat = self::pejabatUnit($direksi, $pengaju);

                    if ($pejabat && ! collect($jalur)->contains('user_id', $pejabat->id)) {
                        $jalur[] = self::bentuk($pejabat, $direksi);
                    }
                }

                break;
            }

            $sekarang = $sekarang->parent;
        }

        // Pastikan direktur selalu menjadi tujuan akhir.
        foreach (self::puncak($pengaju) as $p) {
            if (! collect($jalur)->contains('user_id', $p['user_id'])) {
                $jalur[] = $p;
            }
        }

        return $jalur;
    }

    /**
     * Apakah pengguna ini kepala dari unit yang diberikan?
     */
    private static function kepalaDariUnit(User $user, Unit $unit): bool
    {
        $peran = self::PERAN_JENJANG[$unit->type] ?? null;

        return $peran !== null && $user->hasRole($peran);
    }

    /**
     * Pejabat berwenang pada satu unit.
     */
    private static function pejabatUnit(Unit $unit, User $pengaju): ?User
    {
        $peran = self::PERAN_JENJANG[$unit->type] ?? null;

        $kandidat = User::query()
            ->where('unit_id', $unit->id)
            ->whereKeyNot($pengaju->id)
            ->when($peran, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $peran)))
            ->orderBy('id')
            ->first();

        if ($kandidat) {
            return $kandidat;
        }

        // Cadangan: pengguna berperingkat tertinggi di unit itu. Tanpa ini,
        // bagan yang belum lengkap menghasilkan jalur kosong.
        return User::query()
            ->where('unit_id', $unit->id)
            ->whereKeyNot($pengaju->id)
            ->get()
            ->reject(fn (User $u) => self::peringkatPeran($u) <= self::peringkatPeran($pengaju))
            ->sortByDesc(fn (User $u) => self::peringkatPeran($u))
            ->first();
    }

    /**
     * Direktur — satu orang, puncak rantai.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function puncak(User $pengaju): array
    {
        $direktur = User::query()
            ->whereKeyNot($pengaju->id)
            ->whereHas('roles', fn ($r) => $r->where('name', 'direktur'))
            ->orderBy('id')
            ->first();

        return $direktur ? [self::bentuk($direktur, $direktur->unit)] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private static function bentuk(User $u, ?Unit $unit): array
    {
        return [
            'user_id' => $u->id,
            'nama' => $u->name,
            'jabatan' => $u->roles->pluck('name')->first() ?? '-',
            'unit' => $unit?->name,
            'jenjang' => $unit?->type ?? '-',
        ];
    }

    /**
     * Peringkat peran, untuk memilih pejabat cadangan.
     */
    public static function peringkatPeran(User $u): int
    {
        return $u->roles->pluck('name')->map(fn ($r) => self::PERINGKAT[$r] ?? 0)->max() ?? 0;
    }

    /**
     * Atasan berikutnya yang harus menerima naskah dari $pengaju.
     *
     * @return array<string, mixed>|null
     */
    public static function atasanBerikutnya(User $pengaju): ?array
    {
        return self::jalurUntuk($pengaju)[0] ?? null;
    }

    /**
     * Bolehkah $pengaju mengirim naskah langsung kepada $tujuan?
     *
     * Hanya kepada ATASAN BERIKUTNYA pada jalur. Naik satu jenjang per
     * langkah — inilah yang membuat staf tidak pernah bisa melompat ke
     * direktur, meskipun direktur ada di ujung jalurnya.
     */
    public static function bolehKirimKe(User $pengaju, User $tujuan): bool
    {
        if ($pengaju->id === $tujuan->id) {
            return false;
        }

        $berikut = self::atasanBerikutnya($pengaju);

        if ($berikut && $berikut['user_id'] === $tujuan->id) {
            return true;
        }

        // Pengelola sistem dan sekretaris boleh mendistribusikan lebih jauh.
        return $pengaju->hasAnyRole(['super_admin', 'admin', 'sekretaris']);
    }

    /**
     * Penjelasan penolakan untuk ditampilkan ke pengguna.
     */
    public static function alasanPenolakan(User $pengaju, User $tujuan): ?string
    {
        if (self::bolehKirimKe($pengaju, $tujuan)) {
            return null;
        }

        $berikut = self::atasanBerikutnya($pengaju);

        $saran = $berikut
            ? $berikut['nama'].' ('.$berikut['jabatan'].')'
            : 'atasan langsung Anda';

        return 'Naskah harus diteruskan bertahap. Langkah berikutnya adalah '.$saran.'. '
            .$tujuan->name.' bukan atasan berikutnya pada jalur persetujuan Anda.';
    }

    /**
     * Pilihan penerima yang sah untuk formulir (hanya atasan berikutnya, dan
     * seluruh jalur untuk pengelola sistem/sekretaris).
     *
     * @return array<int, array{id: int, nama: string, label: string}>
     */
    public static function pilihanPenerima(User $pengaju): array
    {
        $jalur = self::jalurUntuk($pengaju);

        if ($pengaju->hasAnyRole(['super_admin', 'admin', 'sekretaris'])) {
            return collect($jalur)->map(fn ($x) => [
                'id' => $x['user_id'],
                'nama' => $x['nama'],
                'label' => $x['nama'].' — '.$x['jabatan'].($x['unit'] ? ' ('.$x['unit'].')' : ''),
            ])->all();
        }

        $berikut = $jalur[0] ?? null;

        return $berikut ? [[
            'id' => $berikut['user_id'],
            'nama' => $berikut['nama'],
            'label' => $berikut['nama'].' — '.$berikut['jabatan'].($berikut['unit'] ? ' ('.$berikut['unit'].')' : ''),
        ]] : [];
    }
}
