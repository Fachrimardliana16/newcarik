<?php

namespace Tests\Unit\Services;

use App\Models\Disposisi;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\DisposisiRoutingService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * The real org chart, as seeded by UnitSeeder:
 *
 *   Direksi
 *   |- Direktur Utama   Sugeng S.T.
 *   |- Direktur Umum    H. Baryono, S.H.
 *   |- Bagian Umum       Yuni Setyowati
 *   |  |- Kepegawaian, Kerumahtanggaan, Hukum dan Humas, IT
 *   |  '- Kesekretariatan dan Kearsipan  Susi Herawati  <- sekretaris (gatekeeper)
 *   |- Bagian Teknik     Widi Asmoko -> Perencanaan / NRW-GIS / Produksi / Transmisi
 *   |- Bagian Hubungan Langganan Adik Purwo -> Pelayanan / Bacameter / Pemasaran
 *   |- Bagian Keuangan   Andjar Iswanto -> Anggaran / Verifikasi / Gudang
 *   |- Bagian SPI        Triyono (no sub-department)
 *   '- Cabang & Unit IKK (siblings of the sub-departments, reporting to the director)
 *
 * THE RULE UNDER TEST: no letter reaches a director except through the
 * secretary. Every escalation path terminates at Kesekretariatan dan Kearsipan.
 */
class DisposisiRoutingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DisposisiRoutingService $routing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(UnitSeeder::class);

        // SuratMasukObserver notifies every admin on create, and the routing
        // chart deliberately has no admin users — those are system accounts, not
        // part of the organisation. Creating the roles (empty) keeps the
        // factory's SuratMasuk working without inventing a fake administrator.
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('super_admin', 'web');

        $this->routing = app(DisposisiRoutingService::class);
    }

    private function user(string $unitCode, ?string $nameContains = null): User
    {
        $query = User::with(['unit', 'roles'])
            ->whereHas('unit', fn ($q) => $q->where('code', $unitCode));

        if ($nameContains !== null) {
            $query->where('name', 'like', '%'.$nameContains.'%');
        }

        return $query->firstOrFail();
    }

    /**
     * A plain staff member inside the given unit — someone who holds the `staff`
     * role, so their routing is decided purely by the unit they are in. Filtering
     * on the role matters: a unit also holds its head, and which one comes back
     * from an unfiltered query is arbitrary.
     */
    private function staffIn(string $unitCode): User
    {
        return User::with(['unit', 'roles'])
            ->role('staff')
            ->whereHas('unit', fn ($q) => $q->where('code', $unitCode))
            ->firstOrFail();
    }

    /**
     * The named holder of $role inside $unitCode. Every unit in the chart holds
     * both its head and a synthetic staff member, so selecting a specific person
     * has to filter on the role rather than rely on row order.
     */
    private function userInUnitWithRole(string $unitCode, string $role): User
    {
        return User::with(['unit', 'roles'])
            ->role($role)
            ->whereHas('unit', fn ($q) => $q->where('code', $unitCode))
            ->firstOrFail();
    }

    /** The gatekeeper, Susi Herawati of Kesekretariatan dan Kearsipan. */
    private function secretary(): User
    {
        return $this->user('SUB-UMUM-KESEKRETARIATAN');
    }

    private function director(): User
    {
        return $this->user('DIR', 'Sugeng S.T');
    }

    private function otherDirector(): User
    {
        return $this->user('DIR', 'Baryono');
    }

    // ==================================================================
    // The gate itself
    // ==================================================================

    /** @test */
    public function test_no_one_but_the_secretary_and_directors_may_reach_a_director()
    {
        $cabangHead = $this->user('CAB-KOTA');
        $kabagUmum = $this->user('DEPT-UMUM');
        $kasubagTeknik = $this->user('SUB-TEKNIK-PRODUKSI');

        foreach ([$cabangHead, $kabagUmum, $kasubagTeknik] as $sender) {
            $this->assertFalse(
                $this->routing->canRouteTo($sender, $this->director()),
                "{$sender->name} must not reach a director directly"
            );
        }

        // Yang dikecualikan: sekretaris (menyerahkan surat hasil register ke
        // direktur) dan direktur lain (serah terima setingkat).
        $this->assertTrue($this->routing->canRouteTo($this->secretary(), $this->director()));
        $this->assertFalse(
            $this->routing->canRouteTo($this->director(), $this->otherDirector()),
            'direktur turun ke pimpinan unit, bukan ke direktur lain'
        );
    }

    /** @test */
    public function test_every_internal_leader_can_escalate_to_the_secretary()
    {
        $leaderUnits = [
            'SUB-TEKNIK-PRODUKSI',
            'DEPT-KEUANGAN',
            'DEPT-SPI',
            'CAB-KOTA',
            'IKK-KEMANGKON',
        ];

        foreach ($leaderUnits as $code) {
            $this->assertTrue(
                $this->routing->canRouteTo($this->user($code), $this->secretary()),
                "The head of {$code} must be able to escalate to the secretary"
            );
        }
    }

    /** @test */
    public function test_a_plain_staff_member_can_only_reach_their_own_sub_department()
    {
        // Staff have exactly one way up: their own sub-department head. They do
        // not reach the director, nor the secretary directly — routing a letter
        // around the sub-department head is the same level-skip the hierarchy
        // exists to prevent, and the head is the person who decides escalation.
        $staff = $this->staffIn('SUB-TEKNIK-PRODUKSI');

        $this->assertFalse($this->routing->canRouteTo($staff, $this->director()));
        $this->assertFalse($this->routing->canRouteTo($staff, $this->secretary()));
        $this->assertTrue($this->routing->canRouteTo($staff, $this->user('SUB-TEKNIK-PRODUKSI')));
    }

    /** @test */
    public function test_the_secretary_can_route_to_anyone_including_both_directors()
    {
        $secretary = $this->secretary();

        $this->assertTrue($this->routing->canRouteTo($secretary, $this->director()));
        $this->assertTrue($this->routing->canRouteTo($secretary, $this->otherDirector()));
        $this->assertTrue($this->routing->canRouteTo($secretary, $this->user('DEPT-SPI')));
        $this->assertTrue($this->routing->canRouteTo($secretary, $this->user('CAB-KOTA')));
    }

    /** @test */
    public function test_there_is_exactly_one_secretary_in_the_chart()
    {
        // The gate is only a gate if there is one gatekeeper.
        $this->assertSame(1, User::role('sekretaris')->count());
        $this->assertSame(
            'Susi Herawati',
            $this->secretary()->name
        );
    }

    // ==================================================================
    // Departments
    // ==================================================================

    /** @test */
    public function test_a_department_head_can_hand_off_to_another_department_head()
    {
        $this->assertTrue(
            $this->routing->canRouteTo($this->user('DEPT-UMUM'), $this->user('DEPT-TEKNIK'))
        );
        $this->assertTrue(
            $this->routing->canRouteTo($this->user('DEPT-TEKNIK'), $this->user('DEPT-KEUANGAN'))
        );
    }

    /** @test */
    public function test_a_department_head_can_reach_their_own_sub_department_heads()
    {
        $kabag = $this->user('DEPT-TEKNIK');

        foreach (['SUB-TEKNIK-PERENCANAAN', 'SUB-TEKNIK-PRODUKSI'] as $sub) {
            $this->assertTrue($this->routing->canRouteTo($kabag, $this->user($sub)));
        }
    }

    /** @test */
    public function test_a_department_head_routes_to_sub_department_heads_only()
    {
        $kabag = $this->user('DEPT-KEUANGAN');

        // Lintas departemen diserahkan ke pimpinan departemen penerima, bukan
        // menembus ke kepala sub bagian atau staff departemen lain.
        $this->assertFalse($this->routing->canRouteTo($kabag, $this->user('SUB-TEKNIK-PRODUKSI')));
        $this->assertFalse($this->routing->canRouteTo($kabag, $this->staffIn('SUB-TEKNIK-PRODUKSI')));

        // Yang diperbolehkan: pimpinan setingkat (serah terima antar bagian).
        $this->assertTrue($this->routing->canRouteTo($kabag, $this->user('DEPT-TEKNIK')));
    }

    /** @test */
    public function test_a_department_head_cannot_reach_into_a_branch()
    {
        // The branch head reports to the director, and the director is reached
        // through the secretary, so this must go up first.
        $kabag = $this->user('DEPT-TEKNIK');

        $this->assertFalse($this->routing->canRouteTo($kabag, $this->user('CAB-KOTA')));
    }

    /** @test */
    public function test_a_sub_department_head_reaches_their_own_head_and_the_secretary_only()
    {
        $kasubag = $this->user('SUB-TEKNIK-PRODUKSI');

        $this->assertTrue($this->routing->canRouteTo($kasubag, $this->user('DEPT-TEKNIK')));
        $this->assertTrue($this->routing->canRouteTo($kasubag, $this->secretary()));

        // Not another department's head directly, not a branch, not a director.
        $this->assertFalse($this->routing->canRouteTo($kasubag, $this->user('DEPT-KEUANGAN')));
        $this->assertFalse($this->routing->canRouteTo($kasubag, $this->user('CAB-KOTA')));
        $this->assertFalse($this->routing->canRouteTo($kasubag, $this->director()));
    }

    /** @test */
    public function test_staff_stay_inside_their_own_sub_department()
    {
        $staff = $this->staffIn('SUB-TEKNIK-PRODUKSI');

        $this->assertTrue($this->routing->canRouteTo($staff, $this->user('SUB-TEKNIK-PRODUKSI')));
        $this->assertFalse($this->routing->canRouteTo($staff, $this->user('SUB-TEKNIK-TRANSMISI')));
        $this->assertFalse($this->routing->canRouteTo($staff, $this->user('DEPT-TEKNIK')));
        $this->assertFalse($this->routing->canRouteTo($staff, $this->user('CAB-KOTA')));
    }

    // ==================================================================
    // Branches / units
    // ==================================================================

    /** @test */
    public function test_a_branch_is_a_sibling_of_a_sub_bagian_and_reports_to_the_director()
    {
        $cabang = Unit::where('code', 'CAB-KOTA')->firstOrFail();
        $sub = Unit::where('code', 'SUB-TEKNIK-PRODUKSI')->firstOrFail();
        $direksi = Unit::where('code', 'DIR')->firstOrFail();

        $this->assertSame(Unit::TYPE_UNIT_CABANG, $cabang->type);
        $this->assertTrue($cabang->isBranch());
        $this->assertTrue($cabang->reportsToDirector());
        $this->assertSame($direksi->id, $cabang->parent_id);
        $this->assertSame(Unit::LEVEL_UNIT_CABANG, $cabang->level);

        // Peer level, different parent: NOT a child of a department.
        $this->assertSame($sub->level, $cabang->level);
        $this->assertNotSame($sub->parent_id, $cabang->parent_id);

        // A branch has no department; that is the point of it.
        $this->assertNull($cabang->department());
    }

    /** @test */
    public function test_a_branch_head_stays_inside_the_branch_and_escalates_to_the_secretary()
    {
        // Each unit holds its head AND a synthetic staff member, so the head has
        // to be selected by role — an unfiltered lookup could return either.
        $cabangHead = $this->userInUnitWithRole('CAB-KOTA', 'kepala_cabang');

        // Aturan: kepala cabang TIDAK menembak staff langsung; disposisinya turun
        // ke kepala sub bagian / kepala seksi, atau naik ke sekretaris.
        $this->assertFalse(
            $this->routing->canRouteTo($cabangHead, $this->staffIn('CAB-KOTA')),
            'kepala cabang tidak boleh langsung ke staff'
        );
        $this->assertTrue($this->routing->canRouteTo($cabangHead, $this->secretary()));

        $this->assertFalse($this->routing->canRouteTo($cabangHead, $this->user('DEPT-TEKNIK')));
        $this->assertFalse($this->routing->canRouteTo($cabangHead, $this->director()));
    }

    /** @test */
    public function test_a_branch_cannot_reach_into_a_department_directly()
    {
        $cabangHead = $this->userInUnitWithRole('CAB-KOTA', 'kepala_cabang');

        $this->assertFalse($this->routing->canRouteTo($cabangHead, $this->user('SUB-TEKNIK-PRODUKSI')));
        $this->assertFalse($this->routing->canRouteTo($cabangHead, $this->user('DEPT-KEUANGAN')));
    }

    /** @test */
    public function test_one_branch_head_cannot_reach_another_branch()
    {
        $this->assertFalse(
            $this->routing->canRouteTo(
                $this->userInUnitWithRole('CAB-KOTA', 'kepala_cabang'),
                $this->userInUnitWithRole('IKK-KEMANGKON', 'kepala_cabang')
            )
        );
    }

    // ==================================================================
    // Universal
    // ==================================================================

    /** @test */
    public function test_nobody_can_dispose_to_themselves()
    {
        $this->assertFalse($this->routing->canRouteTo($this->director(), $this->director()));
        $this->assertFalse($this->routing->canRouteTo($this->secretary(), $this->secretary()));
    }

    /** @test */
    public function test_a_director_only_routes_down_to_unit_leaders()
    {
        // Aturan: direktur TIDAK melompat ke staff pelaksana. Disposisinya turun
        // ke kepala bagian / kepala cabang lebih dulu, yang lalu meneruskan.
        $direktur = $this->director();

        $this->assertTrue($this->routing->canRouteTo($direktur, $this->user('DEPT-SPI')));
        $this->assertTrue($this->routing->canRouteTo($direktur, $this->user('CAB-KOTA')));

        // Kepala sub bagian tidak menerima langsung dari direktur: harus lewat
        // kepala bagian departemennya.
        $this->assertFalse(
            $this->routing->canRouteTo($direktur, $this->user('SUB-TEKNIK-PRODUKSI'))
        );
    }

    // ==================================================================
    // Enforced on write, not only in the form
    // ==================================================================

    /** @test */
    public function test_the_model_rejects_a_disposition_that_skips_the_secretary()
    {
        $surat = SuratMasuk::factory()->create();

        $this->expectException(ValidationException::class);

        Disposisi::create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->user('DEPT-TEKNIK')->id,
            'kepada_user_id' => $this->director()->id,
            'instruksi' => 'Langsung ke direktur',
            'prioritas' => 'Biasa',
            'status' => 'Pending',
        ]);
    }

    /** @test */
    public function test_a_valid_disposition_through_the_secretary_is_accepted_and_stamped()
    {
        $surat = SuratMasuk::factory()->create();
        $sender = $this->user('DEPT-TEKNIK');

        $disposisi = Disposisi::create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $sender->id,
            'kepada_user_id' => $this->secretary()->id,
            'instruksi' => 'Mohon ditindaklanjuti',
            'prioritas' => 'Biasa',
            'status' => 'Pending',
        ]);

        $this->assertSame($sender->unit_id, $disposisi->dari_unit_id);
        $this->assertSame($this->secretary()->unit_id, $disposisi->kepada_unit_id);
        $this->assertSame(1, (int) $disposisi->step);
    }
}