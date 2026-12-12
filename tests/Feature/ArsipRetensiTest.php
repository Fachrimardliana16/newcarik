<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\JadwalRetensiArsip;
use App\Models\KlasifikasiArsip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Retention phase for an archive record, derived from its classification's JRA
 * (Jadwal Retensi Arsip) — the ANRI schedule.
 *
 * fase_retensi is what the table badges as Aktif / Inaktif / Usul Musnah, and it
 * is the only thing standing between an over-age record and being destroyed.
 * The boundary years are off-by-one bait, so they are asserted explicitly.
 */
class ArsipRetensiTest extends TestCase
{
    use RefreshDatabase;

    private KlasifikasiArsip $klasifikasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->klasifikasi = KlasifikasiArsip::factory()->create(['kode' => '1.1', 'nama' => 'Surat Keputusan']);
    }

    private function jra(array $overrides = []): JadwalRetensiArsip
    {
        return JadwalRetensiArsip::create(array_merge([
            'klasifikasi_arsip_id' => $this->klasifikasi->id,
            'retensi_aktif' => 2,
            'retensi_inaktif' => 3,
            'keterangan_penyusutan' => 'Musnah',
        ], $overrides));
    }

    private function arsipInYear(int $year, array $overrides = []): Arsip
    {
        return Arsip::create(array_merge([
            'klasifikasi_arsip_id' => $this->klasifikasi->id,
            'nomor_arsip' => 'ARS-'.$year.'-'.uniqid(),
            'nama_berkas' => 'Berkas '.$year,
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Biasa',
            'tanggal_cipta' => $year.'-06-15',
            'status_arsip' => 'Aktif',
        ], $overrides));
    }

    public function test_a_classification_without_a_jra_says_so_instead_of_pretending(): void
    {
        $arsip = $this->arsipInYear(now()->year);

        $this->assertSame('Tidak Ada JRA', $arsip->fase_retensi);
    }

    public function test_a_fresh_record_is_aktif(): void
    {
        $this->jra();

        $this->assertSame('Aktif', $this->arsipInYear(now()->year)->fase_retensi);
    }

    public function test_the_last_aktif_year_is_still_aktif(): void
    {
        $this->jra(['retensi_aktif' => 2]);

        // umur <= retensi_aktif, so the boundary year belongs to the active phase.
        $this->assertSame('Aktif', $this->arsipInYear(now()->year - 2)->fase_retensi);
    }

    public function test_the_year_after_the_active_retention_becomes_inaktif(): void
    {
        $this->jra(['retensi_aktif' => 2, 'retensi_inaktif' => 3]);

        $this->assertSame('Inaktif', $this->arsipInYear(now()->year - 3)->fase_retensi);
    }

    public function test_the_last_inaktif_year_is_still_inaktif(): void
    {
        $this->jra(['retensi_aktif' => 2, 'retensi_inaktif' => 3]);

        // 2 + 3 = 5, and the comparison is <=, so year 5 is the final inactive year.
        $this->assertSame('Inaktif', $this->arsipInYear(now()->year - 5)->fase_retensi);
    }

    public function test_beyond_the_schedule_it_is_proposed_for_destruction(): void
    {
        $this->jra(['retensi_aktif' => 2, 'retensi_inaktif' => 3, 'keterangan_penyusutan' => 'Musnah']);

        $this->assertSame('Usul Musnah', $this->arsipInYear(now()->year - 6)->fase_retensi);
    }

    public function test_the_destruction_label_follows_the_jra_disposition(): void
    {
        $this->jra(['keterangan_penyusutan' => 'Permanen']);

        $this->assertSame('Usul Permanen', $this->arsipInYear(now()->year - 20)->fase_retensi);
    }

    public function test_a_zero_retention_schedule_treats_the_creation_year_as_the_last_active_one(): void
    {
        // retensi_aktif 0 + retensi_inaktif 0. The comparison is `umur <=
        // retensi_aktif`, so umur 0 still lands in the active phase: a record
        // created this year is "the last active year", and only next year's
        // record reads as over schedule. Pinned because the alternative reading —
        // zero means destroy immediately — is also defensible, and the two only
        // differ at the boundary.
        $this->jra(['retensi_aktif' => 0, 'retensi_inaktif' => 0]);

        $this->assertSame('Aktif', $this->arsipInYear(now()->year)->fase_retensi);
        $this->assertSame('Usul Musnah', $this->arsipInYear(now()->year - 1)->fase_retensi);
    }

    public function test_the_phase_is_independent_of_the_stored_status_column(): void
    {
        $this->jra();

        // status_arsip is a manual field a user can edit; fase_retensi is derived
        // from the JRA. If fase_retensi were read off status_arsip, editing the
        // column in the UI would silently change the legal retention phase.
        $arsip = $this->arsipInYear(now()->year - 10, ['status_arsip' => 'Aktif']);

        $this->assertSame('Usul Musnah', $arsip->fase_retensi);
    }

    public function test_a_creation_date_is_mandatory_so_the_phase_is_always_known(): void
    {
        $this->jra();

        // The model falls back to the current year when tanggal_cipta is falsy, but
        // the column is NOT NULL, so a record without one cannot exist. Pinned so
        // the fallback in getFaseRetensiAttribute is understood as dead code rather
        // than as a supported case.
        $arsip = $this->arsipInYear(now()->year - 7);

        $this->assertSame('Usul Musnah', $arsip->fase_retensi);

        $this->expectException(\Illuminate\Database\QueryException::class);

        $arsip->tanggal_cipta = null;
        $arsip->save();
    }

    public function test_two_classifications_keep_independent_schedules(): void
    {
        $this->jra(['retensi_aktif' => 1, 'retensi_inaktif' => 1]);

        $other = KlasifikasiArsip::factory()->create(['kode' => '2.1', 'nama' => 'Notulen']);
        JadwalRetensiArsip::create([
            'klasifikasi_arsip_id' => $other->id,
            'retensi_aktif' => 10,
            'retensi_inaktif' => 10,
            'keterangan_penyusutan' => 'Permanen',
        ]);

        $old = $this->arsipInYear(now()->year - 4);
        $fresh = Arsip::create([
            'klasifikasi_arsip_id' => $other->id,
            'nomor_arsip' => 'ARS-OTHER-'.uniqid(),
            'nama_berkas' => 'Notulen lama',
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Biasa',
            'tanggal_cipta' => now()->year - 4 . '-01-01',
            'status_arsip' => 'Aktif',
        ]);

        $this->assertSame('Usul Musnah', $old->fase_retensi);
        $this->assertSame('Aktif', $fresh->fase_retensi);
    }

    public function test_the_archive_number_is_unique(): void
    {
        $this->arsipInYear(now()->year, ['nomor_arsip' => 'ARS/DUP/001']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $this->arsipInYear(now()->year, ['nomor_arsip' => 'ARS/DUP/001']);
    }
}
