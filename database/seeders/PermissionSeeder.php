<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Roles the whole app is built around.
     *
     * These used to be created only by UserSeeder, so any test that seeded
     * PermissionSeeder alone — the public form tests, for instance — blew up
     * with RoleDoesNotExist the moment it tried to assign one. A role is a
     * property of the application, not of a particular seeder, so it is created
     * here and UserSeeder simply reuses whatever already exists.
     */
    public const ROLES = [
        'super_admin' => ['superadmin', 'admin', 'app'],
        'admin' => ['admin', 'app'],
        'direktur' => ['app'],
        'sekretaris' => ['admin', 'app'],
        'kepala_bagian' => ['app'],
        'kepala_cabang' => ['app'],
        'kepala_sub_bagian' => ['app'],
        'staff' => ['app'],
    ];

    public static function ensureRoles(): void
    {
        // Cache internal Spatie harus dibuang setelah menulis role/permission,
        // kalau tidak $user->can() memakai daftar lama dan menolak akses.

        foreach (self::ROLES as $name => $panels) {
            Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['panel_access' => $panels],
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Seeder ini menulis nama izin dengan format yang dipakai kode lama:
     * snake_case + garis bawah, mis. `view_surat_masuk`, `page_dashboard`.
     *
     * Sejak filament-shield v4 format bawaan berubah menjadi
     * `View:SuratMasuk` (pascal, separator titik dua) dan helper
     * `FilamentShield::getPermissionIdentifier()` sudah tidak ada. Nama izin
     * TIDAK boleh diubah di sini: seluruh Policy dan database yang sudah
     * berjalan memakai nama lama, dan menggantinya diam-diam akan mencabut
     * akses semua pengguna. Karena itu identifier diturunkan sendiri dari
     * nama resource/page/widget.
     */
    /**
     * Daftar izin diturunkan dari config/panel.php, bukan dari discovery
     * Filament. Nama izinnya tetap snake_case seperti sebelumnya supaya Policy
     * dan data role yang sudah ada tidak perlu diubah.
     */
    public function run(): void
    {
        self::ensureRoles();

        $actions = ['view', 'view_any', 'create', 'update', 'restore', 'restore_any', 'replicate', 'reorder', 'delete', 'delete_any', 'force_delete', 'force_delete_any'];

        $resources = [];
        foreach (config('panel.panels', []) as $panel) {
            foreach ($panel['resources'] ?? [] as $slug => $def) {
                $resources[$def['permission'] ?? $slug] = true;
            }
        }

        foreach (array_keys($resources) as $permission) {
            // Tanda titik dua DIPERTAHANKAN: Policy memanggil
            // $user->can('view_any_surat::masuk'), jadi mengubahnya menjadi
            // garis bawah membuat setiap izin tidak pernah cocok (403 di semua
            // halaman panel).
            $identifier = $permission;

            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}_{$identifier}",
                    'guard_name' => 'web',
                ]);
            }
        }

        self::assignToRoles();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Tetapkan izin ke peran.
     *
     * Dulu ini hanya terjadi di UserSeeder, sehingga tes yang menjalankan
     * PermissionSeeder saja (jalur yang wajar) mendapat peran tanpa izin dan
     * setiap halaman panel menjawab 403.
     */
    /**
     * Matriks izin per peran.
     *
     * Sebelumnya setiap peran diberi SELURUH izin (`syncPermissions($all)`),
     * sehingga staf pun memegang delete_user / delete_role — pembatasan hanya
     * terjadi karena staf tidak bisa membuka panel admin. Sekarang izin
     * dibatasi per kelompok aksi dan per subjek.
     */
    private const ROLE_MATRIX = [
        // Peran  => daftar awalan subjek yang boleh dikelola
        'super_admin' => ['*'],
        'admin' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi', 'arsip', 'arsip::digital', 'buku::tamu', 'tembusan',
            'klasifikasi::arsip', 'kategori::nota::dinas', 'tata::naskah', 'status::surat', 'template::surat', 'user::delegation',
            'manual::book', 'user',
        ],
        'sekretaris' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi', 'arsip', 'arsip::digital', 'buku::tamu', 'tembusan',
            'manual::book',
        ],
        'kepala_bagian' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi', 'tembusan',
        ],
        'kepala_cabang' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi', 'tembusan',
        ],
        'kepala_sub_bagian' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi', 'tembusan',
        ],
        'direktur' => [
            // Direktur mendisposisikan surat masuk — termasuk membuat disposisi
            // baru — jadi aksi create/update harus ada, bukan hanya view.
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas', 'review::surat',
            'splaner', 'notulensi',
        ],
        'staff' => [
            'surat::masuk', 'surat::keluar', 'disposisi', 'nota::dinas',
            'splaner', 'notulensi', 'buku::tamu',
        ],
        // Staff hanya boleh MELIHAT arsip, tidak mengelolanya.
        '__staff_view_only' => [
            'view_arsip', 'view_any_arsip',
            'view_arsip_digital', 'view_any_arsip_digital',
            'view_klasifikasi_arsip', 'view_any_klasifikasi_arsip',
        ],
    ];

    /**
     * Aksi yang boleh dilakukan per peran.
     *
     * @var array<string, array<int, string>>
     */
    private const ROLE_ACTIONS = [
        'super_admin' => ['*'],
        'admin' => ['view', 'view_any', 'create', 'update', 'restore', 'restore_any', 'replicate', 'reorder', 'delete', 'delete_any', 'force_delete', 'force_delete_any'],
        'sekretaris' => ['view', 'view_any', 'create', 'update'],
        'kepala_bagian' => ['view', 'view_any', 'create', 'update'],
        'kepala_cabang' => ['view', 'view_any', 'create', 'update'],
        'kepala_sub_bagian' => ['view', 'view_any', 'create', 'update'],
        // Direktur mendisposisikan: butuh create, bukan sekadar view/update.
        'direktur' => ['view', 'view_any', 'create', 'update'],
        'staff' => ['view', 'view_any', 'create', 'update'],
    ];

    public static function assignToRoles(): void
    {
        $semua = Permission::all();

        foreach (array_keys(self::ROLES) as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

            if (! $role) {
                continue;
            }

            $subjek = self::ROLE_MATRIX[$roleName] ?? [];
            $aksi = self::ROLE_ACTIONS[$roleName] ?? ['view', 'view_any'];

            if ($subjek === ['*']) {
                $role->syncPermissions($semua);

                continue;
            }

            // Aksi multi-kata (view_any, delete_any, force_delete…) harus dicoba
            // lebih dulu; memotong pada '_' pertama menghasilkan "view" bukan
            // "view_any", sehingga awalan subjek tidak pernah cocok.
            $aksiUrut = collect($aksi)->sortByDesc(fn ($a) => strlen($a))->values()->all();

            $dipilih = $semua->filter(function (Permission $p) use ($subjek, $aksiUrut) {
                foreach ($aksiUrut as $action) {
                    $prefix = $action.'_';

                    if (! str_starts_with($p->name, $prefix)) {
                        continue;
                    }

                    $subject = substr($p->name, strlen($prefix));

                    return in_array($subject, $subjek, true);
                }

                return false;
            });

            // Subjek yang hanya boleh DILIHAT (bukan dikelola) oleh peran ini.
            $lihatSaja = self::ROLE_MATRIX['__'.$roleName.'_view_only'] ?? [];

            if ($lihatSaja !== []) {
                $dipilih = $dipilih->merge(
                    $semua->filter(fn (Permission $p) => in_array($p->name, $lihatSaja, true))
                );
            }

            // SRIKANDI: registrasi naskah masuk hanya oleh TU/Sekretaris
            // (di aplikasi ini peran admin). Peran lain tetap boleh melihat.
            if (! in_array($roleName, ['super_admin', 'admin', 'sekretaris'], true)) {
                $dipilih = $dipilih->reject(fn (Permission $p) => $p->name === 'create_surat::masuk');
            }

            // Semua peran boleh MELIHAT arsip (akses per-record tetap
            // dibatasi ArsipPolicy lewat DocumentVisibility naskah sumber).
            foreach (['view_arsip', 'view_any_arsip', 'view_arsip::digital', 'view_any_arsip::digital'] as $extra) {
                $perm = $semua->firstWhere('name', $extra);
                if ($perm && ! $dipilih->contains('id', $perm->id)) {
                    $dipilih->push($perm);
                }
            }

            $role->syncPermissions($dipilih);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Identifier snake_case untuk sebuah resource (dipakai bila perlu).
     */
    public static function identifier(string | object $entity): string
    {
        $class = is_object($entity) ? $entity::class : $entity;
        $base = preg_replace('/(Resource|Page|Widget)$/', '', class_basename($class));

        return str($base)->snake()->toString();
    }

    private static function flushCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
