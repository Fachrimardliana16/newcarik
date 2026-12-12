<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\DigitalSignatureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Builds the real organisation the disposition routing rules depend on.
 *
 *   Direksi
 *   |- Direktur Utama   Sugeng S.T.
 *   |- Direktur Umum    H. Baryono, S.H.
 *   |- Bagian Umum      Yuni Setyowati, S.E
 *   |  |- Kepegawaian                       Yuniati Nurhayah
 *   |  |- Kerumahtanggaan                   Kusumo Satrio Utomo, S.T.
 *   |  |- Hukum dan Humas                   Anggrian Wedha P, S.H.
 *   |  |- Kesekretariatan dan Kearsipan      Susi Herawati  <- the gatekeeper
 *   |  '- Informasi dan Teknologi            M. Manshur Kholiq, S.T.
 *   |- Bagian Teknik    Widi Asmoko, S.T.   -> Perencanaan / NRW dan GIS /
 *   |                                       Produksi / Transmisi dan Distribusi
 *   |- Bagian Hubungan Langganan  Adik Purwo -> Pelayanan Pelanggan / Bacameter /
 *   |                                       Pemasaran
 *   |- Bagian Keuangan  Andjar Iswanto, S.Kom -> Anggaran dan Pendapatan /
 *   |                                       Verifikasi dan Pembukuan / Gudang
 *   |- Bagian SPI       Triyono              (no sub-department)
 *   '- Cabang / Unit IKK (siblings of the sub-departments, level 3)
 *      |- Cabang Kota, Cabang Jenderal Soedirman, Cabang Usman Janatin,
 *      |- Cabang Goentoer Darjono, Cabang Ardilawet,
 *      '- Unit IKK Kemangkon / Rembang / Karangreja / Bukateja
 *
 * Two facts the tree encodes that routing depends on:
 *
 *   1. A cabang/unit is a SIBLING of a sub-bagian, not a child of one. Its
 *      parent is the direksi node, because its head reports to the director.
 *   2. Kesekretariatan dan Kearsipan is an ordinary sub-department of Bagian
 *      Umum, but it is the mail GATEKEEPER: every letter, whoever sends it and
 *      where it came from, reaches a director only through Susi Herawati.
 *
 * This seeder creates its own roles and users idempotently (updateOrCreate) and
 * does NOT truncate, so it is safe to run against a database that already holds
 * real data — unlike UserSeeder.
 */
class UnitSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        $roles = $this->ensureRoles();

        $direksi = Unit::updateOrCreate(
            ['code' => 'DIR'],
            ['name' => 'Direksi', 'type' => Unit::TYPE_DIREKSI, 'parent_id' => null, 'level' => Unit::LEVEL_DIREKSI]
        );

        $this->seedDirectors($direksi, $roles);
        $this->seedDepartments($direksi, $roles);
        $this->seedBranches($direksi, $roles);
        $this->seedStaffPerUnit($roles);
    }

    /**
     * @return array<string, Role>
     */
    private function ensureRoles(): array
    {
        $definitions = [
            'direktur' => ['admin', 'app'],
            'sekretaris' => ['admin', 'app'],
            'kepala_bagian' => ['app'],
            'kepala_cabang' => ['app'],
            'kepala_sub_bagian' => ['app'],
            'staff' => ['app'],
        ];

        $roles = [];

        foreach ($definitions as $name => $panels) {
            $roles[$name] = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['panel_access' => $panels]
            );
        }

        return $roles;
    }

    private function seedDirectors(Unit $direksi, array $roles): void
    {
        // Both directors sit on the direksi node. They are routing-equivalent —
        // each may route to anyone — so a separate unit node would add a row
        // without changing a single rule.
        $this->createPerson(
            name: 'Sugeng S.T.',
            position: 'Direktur Utama',
            role: $roles['direktur'],
            unitId: $direksi->id,
            key: 'DIR-UTAMA'
        );

        $this->createPerson(
            name: 'H. Baryono, S.H.',
            position: 'Direktur Umum',
            role: $roles['direktur'],
            unitId: $direksi->id,
            key: 'DIR-UMUM'
        );
    }

    private function seedDepartments(Unit $direksi, array $roles): void
    {
        $departments = [
            'DEPT-UMUM' => [
                'name' => 'Bagian Umum',
                'head' => 'Yuni Setyowati, S.E',
                'subs' => [
                    'SUB-UMUM-KEPAGAWAIAN' => ['name' => 'Kepegawaian', 'head' => 'Yuniati Nurhayah'],
                    'SUB-UMUM-KERUMAH' => ['name' => 'Kerumahtanggaan', 'head' => 'Kusumo Satrio Utomo, S.T.'],
                    'SUB-UMUM-HUKUM-HUMAS' => ['name' => 'Hukum dan Humas', 'head' => 'Anggrian Wedha P, S.H.'],
                    'SUB-UMUM-KESEKRETARIATAN' => ['name' => 'Kesekretariatan dan Kearsipan', 'head' => 'Susi Herawati', 'secretary' => true],
                    'SUB-UMUM-IT' => ['name' => 'Informasi dan Teknologi', 'head' => 'M. Manshur Kholiq, S.T.'],
                ],
            ],
            'DEPT-TEKNIK' => [
                'name' => 'Bagian Teknik',
                'head' => 'Widi Asmoko, S.T.',
                'subs' => [
                    'SUB-TEKNIK-PERENCANAAN' => ['name' => 'Perencanaan', 'head' => 'Endro Purwoko, A.Md.'],
                    'SUB-TEKNIK-NRW-GIS' => ['name' => 'NRW dan GIS', 'head' => 'Santoso, A.Md.'],
                    'SUB-TEKNIK-PRODUKSI' => ['name' => 'Produksi', 'head' => 'Supandi'],
                    'SUB-TEKNIK-TRANSMISI' => ['name' => 'Transmisi dan Distribusi', 'head' => 'Sopandi'],
                ],
            ],
            'DEPT-HUBLANG' => [
                'name' => 'Bagian Hubungan Langganan',
                'head' => 'Adik Purwo',
                'subs' => [
                    'SUB-HUBLANG-PELAYANAN' => ['name' => 'Pelayanan Pelanggan', 'head' => 'Imam Toni Prasetyo, S.T.'],
                    'SUB-HUBLANG-BACAMETER' => ['name' => 'Bacameter', 'head' => 'Agung Cahyadi, A.Md.'],
                    'SUB-HUBLANG-PEMASARAN' => ['name' => 'Pemasaran', 'head' => 'Berliana Diah Lestari'],
                ],
            ],
            'DEPT-KEUANGAN' => [
                'name' => 'Bagian Keuangan',
                'head' => 'Andjar Iswanto, S.Kom',
                'subs' => [
                    'SUB-KEUANGAN-ANGGARAN' => ['name' => 'Anggaran dan Pendapatan', 'head' => 'Iwan Infantri, S.E.'],
                    'SUB-KEUANGAN-VERIFIKASI' => ['name' => 'Verifikasi dan Pembukuan', 'head' => 'Weby Dwi Arya K, S.E.'],
                    'SUB-KEUANGAN-GUDANG' => ['name' => 'Gudang', 'head' => 'Destara Arnas Maglingga, A.Md.'],
                ],
            ],
            'DEPT-SPI' => [
                'name' => 'Bagian SPI',
                'head' => 'Triyono',
                // SPI has no sub-department: its head handles the work directly.
                'subs' => [],
            ],
        ];

        foreach ($departments as $code => $definition) {
            $department = Unit::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'type' => Unit::TYPE_DEPARTEMENT,
                    'parent_id' => $direksi->id,
                    'level' => Unit::LEVEL_DEPARTEMENT,
                ]
            );

            $this->createPerson(
                name: $definition['head'],
                position: 'Kepala '.$definition['name'],
                role: $roles['kepala_bagian'],
                unitId: $department->id,
                key: $code
            );

            foreach ($definition['subs'] as $subCode => $sub) {
                $subUnit = Unit::updateOrCreate(
                    ['code' => $subCode],
                    [
                        'name' => $sub['name'],
                        'type' => Unit::TYPE_SUB_DEPARTEMENT,
                        'parent_id' => $department->id,
                        'level' => Unit::LEVEL_SUB_DEPARTEMENT,
                    ]
                );

                // Kesekretariatan holds the mail gatekeeper, so it takes the
                // sekretaris role rather than the generic section-head role. The
                // distinction is the whole point: routing treats them differently
                // even though both sit in the same kind of sub-department.
                $subRole = ($sub['secretary'] ?? false)
                    ? $roles['sekretaris']
                    : $roles['kepala_sub_bagian'];

                $this->createPerson(
                    name: $sub['head'],
                    position: 'Kepala '.$sub['name'],
                    role: $subRole,
                    unitId: $subUnit->id,
                    key: $subCode
                );
            }
        }
    }

    private function seedBranches(Unit $direksi, array $roles): void
    {
        $branches = [
            'CAB-KOTA' => 'Tur Tjahjoto, S.ST.',
            'CAB-SOEDIRMAN' => 'Rakhmanto, S.ST.',
            'CAB-USMANJANATIN' => 'Suyitno',
            'CAB-GOENTOERDARJONO' => 'Sugeng, A.Md.',
            'CAB-ARDILAWET' => 'Teguh Kuntjoro, S.ST',
            'IKK-KEMANGKON' => 'Maun Suseno, A.Md.',
            'IKK-REMBANG' => 'Margono',
            'IKK-KARANGREJA' => 'Riyadi',
            'IKK-BUKATEJA' => 'Maun Suseno, A.Md.',
        ];

        foreach ($branches as $code => $head) {
            $branch = Unit::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $this->branchName($code),
                    'type' => Unit::TYPE_UNIT_CABANG,
                    'parent_id' => $direksi->id,
                    'level' => Unit::LEVEL_UNIT_CABANG,
                ]
            );

            $this->createPerson(
                name: $head,
                position: 'Kepala '.$branch->name,
                role: $roles['kepala_cabang'],
                unitId: $branch->id,
                key: $code
            );
        }
    }

    /**
     * One plain staff member per working unit, so the "staff stay inside their own
     * unit" rule has somebody to apply to. These people are synthetic — the named
     * staff members in the org chart have not been supplied yet.
     */
    private function seedStaffPerUnit(array $roles): void
    {
        Unit::query()
            ->whereIn('type', Unit::WORKING_TYPES)
            ->get()
            ->each(function (Unit $unit) use ($roles) {
                $this->createPerson(
                    name: 'Staf '.$unit->name,
                    position: 'Staf '.$unit->name,
                    role: $roles['staff'],
                    unitId: $unit->id,
                    key: 'STAFF-'.$unit->code
                );
            });
    }

    private function branchName(string $code): string
    {
        return str_starts_with($code, 'IKK-')
            ? 'Unit IKK '.Str::title(str_replace('_', ' ', Str::after($code, 'IKK-')))
            : 'Cabang '.Str::title(str_replace('_', ' ', Str::after($code, 'CAB-')));
    }

    /**
     * Create or update one person, keyed by a stable slug so the seed is
     * idempotent and two people sharing a name (there are two Maun Suseno) never
     * collide.
     */
    private function createPerson(
        string $name,
        string $position,
        Role $role,
        int $unitId,
        string $key
    ): User {
        $email = Str::lower(Str::replace('_', '.', $key)).'@carik.local';

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => Str::limit(Str::slug($key), 60, ''),
                'unit_id' => $unitId,
                'email_verified_at' => now(),
                'password' => Hash::make(self::PASSWORD),
            ]
        );

        if (! $user->hasRole($role->name)) {
            $user->assignRole($role);
        }

        // Leaders sign documents, so they need a key pair.
        if ($role->name !== 'staff' && blank($user->signature_private_key)) {
            DigitalSignatureService::generateKeyPair($user);
        }

        return $user;
    }
}