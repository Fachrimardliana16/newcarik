<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\Disposisi;
use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Notifications\CarikNotification;
use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsOfficeOrg;
use Tests\TestCase;

/**
 * Skenario 1 — Surat Masuk eksternal dengan disposisi berjenjang:
 * Sekretaris/Admin mendaftarkan surat untuk Direksi, lalu Direktur
 * mendisposisikan ke Kepala Bagian dan Kepala Bagian ke Kepala Sub Bagian.
 *
 * Catatan penting tentang implementasi saat ini (lihat juga laporan bug):
 * - `status` SuratMasuk tidak berubah otomatis saat disposisi dibuat/ditutup;
 * - `step` disposisi selalu 1 (bukan kedalaman rantai);
 * - aksi "konfirmasi baca / tandai selesai" belum punya endpoint di panel;
 * - notifikasi surat masuk baru dikirim ke admin/super_admin, bukan ke tujuan.
 * Test yang menjelaskan batasan tersebut diberi keterangan "KETIDAKSESUAIAN".
 */
class SuratMasukDisposisiBerjenjangTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    private function kirimSuratMasukEksternal(array $override = []): SuratMasuk
    {
        $data = array_merge([
            'nomor_surat' => 'SM/EXT/2026/001',
            'tanggal_surat' => '2026-12-20',
            'pengirim' => 'Dinas Pendidikan Provinsi',
            'perihal' => 'Undangan Rapat Koordinasi',
            'kode_fungsi' => 'HK/000',
            'keamanan' => 'B',
            'kecepatan' => 'SEGERA',
            'jenis_naskah' => 'undangan',
            'sifat' => 'Segera',
            'tujuan_user_id' => $this->direktur->id,
            'isi_ringkas' => 'Undangan rapat koordinasi tahunan.',
            'file' => $this->buatPdf('undangan-rapat.pdf'),
        ], $override);

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), $data)
            ->assertRedirect(route('panel.app.resource.index', 'surat-masuk'));

        return SuratMasuk::where('nomor_surat', $data['nomor_surat'])->firstOrFail();
    }

    private function disposisiDari(User $dari, SuratMasuk $surat, User $kepada, string $instruksi, string $prioritas = 'Tinggi'): Disposisi
    {
        $this->actingAs($dari)
            ->post(route('panel.app.resource.store', 'disposisi'), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $kepada->id,
                'instruksi' => $instruksi,
                'prioritas' => $prioritas,
            ])
            ->assertRedirect(route('panel.app.resource.index', 'disposisi'));

        return Disposisi::query()
            ->where('surat_masuk_id', $surat->id)
            ->where('dari_user_id', $dari->id)
            ->where('kepada_user_id', $kepada->id)
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * @return array{0: SuratMasuk, 1: Disposisi, 2: Disposisi}
     */
    private function rantaiDuaTahap(): array
    {
        $surat = $this->kirimSuratMasukEksternal();

        $tahap1 = $this->disposisiDari(
            $this->direktur,
            $surat,
            $this->kabagA,
            'Mohon ditindaklanjuti sesuai bidang masing-masing.'
        );

        $tahap2 = $this->disposisiDari(
            $this->kabagA,
            $surat,
            $this->kasubbagA,
            'Koordinasikan dan laporkan hasilnya.',
            'Normal'
        );

        return [$surat, $tahap1, $tahap2];
    }

    // ------------------------------------------------------------------
    // Aktor 1 — Sekretaris / Admin
    // ------------------------------------------------------------------

    public function test_sekretaris_meregistrasi_surat_masuk_eksternal_lengkap_dengan_lampiran(): void
    {
        $surat = $this->kirimSuratMasukEksternal();

        $this->assertMatchesRegularExpression('/^AG-\d{8}-\d{3}$/', $surat->nomor_agenda);
        $this->assertNotEmpty($surat->nomor_agenda);
        $this->assertSame(now()->toDateString(), $surat->tanggal_diterima->toDateString());
        $this->assertSame($this->direktur->id, $surat->tujuan_user_id);
        $this->assertSame($this->sekretaris->id, $surat->created_by);

        // Tahap awal dari ResourceController adalah Review; kolom teks `status`
        // mendapat default 'Diterima'.
        $this->assertSame(
            StatusSurat::where('nama', 'Review')->value('id'),
            $surat->status_surat_id
        );
        $this->assertSame('Diterima', $surat->status);

        // Klasifikasi tata naskah & tenggat dari kecepatan penyampaian.
        $this->assertSame('HK/000', $surat->kode_fungsi);
        $this->assertSame('B', $surat->keamanan);
        $this->assertSame('SEGERA', $surat->kecepatan);
        $this->assertNotNull($surat->tenggat);

        // Lampiran tersimpan terenkripsi dan bisa didekripsi kembali.
        $this->assertNotNull($surat->file_path);
        $this->assertSame('undangan-rapat.pdf', $surat->original_name);
        $this->assertTrue(Storage::disk('local')->exists($surat->file_path));

        $raw = Storage::disk('local')->get($surat->file_path);
        $this->assertStringNotContainsString('%PDF-', $raw, 'lampiran tidak boleh tersimpan sebagai teks biasa');
        $this->assertStringStartsWith(
            '%PDF-',
            (string) FileEncryptionService::decrypt($surat->file_path)
        );
    }

    public function test_notifikasi_surat_masuk_baru_dikirim_ke_admin_dan_direksi(): void
    {
        $this->kirimSuratMasukEksternal();

        Notification::assertSentTo(
            $this->sekretaris,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Surat Masuk Baru'
        );
        Notification::assertSentTo(
            $this->direktur,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Surat Masuk Baru'
        );

        // Datanya tetap dapat dibuka Direksi (direktur melihat lintas unit).
        $surat = SuratMasuk::firstOrFail();

        $this->actingAs($this->direktur)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk()
            ->assertSee('SM/EXT/2026/001');
    }

    // ------------------------------------------------------------------
    // Aktor 2 — Direksi membuat disposisi tahap 1
    // ------------------------------------------------------------------

    public function test_direksi_membuka_surat_dan_mendisposisikan_ke_kepala_bagian(): void
    {
        $surat = $this->kirimSuratMasukEksternal();

        $this->actingAs($this->direktur)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk()
            ->assertSee('SM/EXT/2026/001');

        $disposisi = $this->disposisiDari(
            $this->direktur,
            $surat,
            $this->kabagA,
            'Mohon ditindaklanjuti sesuai bidang masing-masing.'
        );

        $this->assertSame($this->direktur->id, $disposisi->dari_user_id);
        $this->assertSame($this->kabagA->id, $disposisi->kepada_user_id);
        $this->assertSame('Mohon ditindaklanjuti sesuai bidang masing-masing.', $disposisi->instruksi);
        $this->assertSame('Pending', $disposisi->status);
        $this->assertSame(1, (int) $disposisi->step);
        $this->assertSame($this->unitDireksi->id, $disposisi->dari_unit_id);
        $this->assertSame($this->unitDeptA->id, $disposisi->kepada_unit_id);
        $this->assertSame($this->direktur->id, $disposisi->created_by);

        Notification::assertSentTo(
            $this->kabagA,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Disposisi Baru'
                && str_contains((string) $n->body, 'SM/EXT/2026/001')
        );

        // Surat muncul di daftar (inbox) Kepala Bagian karena ada disposisi
        // yang ditujukan kepadanya (DocumentVisibility::scope).
        $this->actingAs($this->kabagA)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertSee('SM/EXT/2026/001');

        $this->actingAs($this->kabagA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk();

        $this->actingAs($this->kabagA)
            ->get(route('panel.app.resource.index', 'disposisi'))
            ->assertOk()
            ->assertSee('SM/EXT/2026/001')
            ->assertSee('Mohon ditindaklanjuti sesuai bidang masing-masing.');
    }

    public function test_status_surat_masuk_mengikuti_tahap_disposisi(): void
    {
        $surat = $this->kirimSuratMasukEksternal();

        $this->disposisiDari($this->direktur, $surat, $this->kabagA, 'Tindak lanjuti.');

        $surat->refresh();
        $this->assertSame('Didisposisi', $surat->status);
        $this->assertSame($this->kabagA->id, $surat->tujuan_user_id);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $surat->status_surat_id);

        $this->disposisiDari($this->kabagA, $surat, $this->kasubbagA, 'Teruskan ke pelaksana.', 'Normal');

        $surat->refresh();
        $this->assertSame('Diproses', $surat->status);
        $this->assertSame($this->kasubbagA->id, $surat->tujuan_user_id);
    }

    // ------------------------------------------------------------------
    // Aktor 3 — Kepala Bagian meneruskan ke Kepala Sub Bagian
    // ------------------------------------------------------------------

    public function test_kepala_bagian_meneruskan_ke_kepala_sub_bagian_dengan_rantai_riwayat_utuh(): void
    {
        [$surat, $tahap1, $tahap2] = $this->rantaiDuaTahap();

        $this->assertSame($this->kabagA->id, $tahap2->dari_user_id);
        $this->assertSame($this->kasubbagA->id, $tahap2->kepada_user_id);
        $this->assertSame($this->unitDeptA->id, $tahap2->dari_unit_id);
        $this->assertSame($this->unitSubA->id, $tahap2->kepada_unit_id);
        $this->assertSame('Pending', $tahap2->status);

        // Riwayat disposisi utuh: Direksi -> Kepala Bagian -> Kepala Sub Bagian.
        $riwayat = $surat->disposisis()->with(['dariUser', 'kepadaUser'])->orderBy('id')->get();

        $this->assertCount(2, $riwayat);
        $this->assertSame([$this->direktur->id, $this->kabagA->id], [
            $riwayat[0]->dari_user_id,
            $riwayat[0]->kepada_user_id,
        ]);
        $this->assertSame([$this->kabagA->id, $this->kasubbagA->id], [
            $riwayat[1]->dari_user_id,
            $riwayat[1]->kepada_user_id,
        ]);
        $this->assertSame('Mohon ditindaklanjuti sesuai bidang masing-masing.', $riwayat[0]->instruksi);
        $this->assertSame('Koordinasikan dan laporkan hasilnya.', $riwayat[1]->instruksi);

        Notification::assertSentTo(
            $this->kasubbagA,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Disposisi Baru'
        );

        // Surat muncul di inbox Kepala Sub Bagian; disposisi tahap 2 tampil,
        // sedangkan disposisi yang bukan untuknya tidak tampil di daftar.
        $this->actingAs($this->kasubbagA)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertSee('SM/EXT/2026/001');

        $this->actingAs($this->kasubbagA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk();

        $this->actingAs($this->kasubbagA)
            ->get(route('panel.app.resource.index', 'disposisi'))
            ->assertOk()
            ->assertSee('Koordinasikan dan laporkan hasilnya.')
            ->assertDontSee('Mohon ditindaklanjuti sesuai bidang masing-masing.');
    }

    public function test_step_disposisi_bertambah_per_jenjang_rantai(): void
    {
        [, $tahap1, $tahap2] = $this->rantaiDuaTahap();

        $this->assertSame(1, (int) $tahap1->step);
        $this->assertSame(2, (int) $tahap2->step);
    }

    // ------------------------------------------------------------------
    // Aktor 4 — Kepala Sub Bagian: baca & selesaikan (batasan implementasi)
    // ------------------------------------------------------------------

    public function test_kepala_sub_bagian_dapat_mengonfirmasi_baca_dan_menandai_disposisi_selesai(): void
    {
        [$surat, $tahap1, $tahap2] = $this->rantaiDuaTahap();

        $this->actingAs($this->kasubbagA)
            ->post(route('panel.app.disposisi.baca', $tahap2->id))
            ->assertRedirect();

        $tahap2->refresh();
        $this->assertSame('Diterima', $tahap2->status);
        $this->assertNotNull($tahap2->dibaca_pada);

        $this->actingAs($this->kasubbagA)
            ->post(route('panel.app.disposisi.selesai', $tahap2->id), [
                'catatan_penyelesaian' => 'Sudah ditindaklanjuti.',
            ])
            ->assertRedirect();

        $tahap2->refresh();
        $tahap1->refresh();
        $surat->refresh();

        $this->assertSame('Selesai', $tahap2->status);
        $this->assertNotNull($tahap2->selesai_pada);
        $this->assertSame('Sudah ditindaklanjuti.', $tahap2->catatan_penyelesaian);

        // Status akhir menyebar ke seluruh rantai dan surat masuk.
        $this->assertSame('Selesai', $tahap1->status);
        $this->assertNotNull($tahap1->selesai_pada);
        $this->assertSame('Selesai', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Signed')->value('id'), $surat->status_surat_id);

        Notification::assertSentTo(
            $this->kabagA,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Update Disposisi'
        );
    }

    public function test_penerima_dan_admin_dapat_memperbarui_disposisi_lewat_resource_tanpa_menimpa_pengirim(): void
    {
        [$surat, $tahap1, $tahap2] = $this->rantaiDuaTahap();

        // Penerima memperbarui disposisinya: pengirim & step asli tetap.
        $this->actingAs($this->kasubbagA)
            ->put(route('panel.app.resource.update', ['disposisi', $tahap2->id]), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $this->kasubbagA->id,
                'instruksi' => $tahap2->instruksi,
                'prioritas' => 'Normal',
                'status' => 'Selesai',
                'catatan_penyelesaian' => 'Selesai lewat form.',
            ])
            ->assertRedirect(route('panel.app.resource.index', 'disposisi'));

        $tahap2->refresh();
        $this->assertSame('Selesai', $tahap2->status);
        $this->assertSame($this->kabagA->id, $tahap2->dari_user_id);
        $this->assertSame(2, (int) $tahap2->step);
        $this->assertNotNull($tahap2->dibaca_pada);
        $this->assertNotNull($tahap2->selesai_pada);
        $this->assertSame('Selesai lewat form.', $tahap2->catatan_penyelesaian);
        $this->assertSame('Selesai', $tahap1->fresh()->status);

        // Admin panel juga memakai field yang benar dan mempertahankan pengirim.
        $this->actingAs($this->sekretaris)
            ->put(route('panel.admin.resource.update', ['disposisi', $tahap2->id]), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $this->kasubbagA->id,
                'instruksi' => 'Instruksi diperbarui admin.',
                'prioritas' => 'Normal',
                'status' => 'Selesai',
                'catatan_penyelesaian' => 'Selesai via admin.',
            ])
            ->assertRedirect(route('panel.admin.resource.index', 'disposisi'));

        $tahap2->refresh();
        $this->assertSame($this->kabagA->id, $tahap2->dari_user_id);
        $this->assertSame('Instruksi diperbarui admin.', $tahap2->instruksi);
        $this->assertSame('Selesai via admin.', $tahap2->catatan_penyelesaian);
        $this->assertSame('Selesai', $tahap2->status);
    }

    public function test_menyelesaikan_disposisi_terakhir_memperbarui_status_rantai_lain(): void
    {
        [$surat, $tahap1, $tahap2] = $this->rantaiDuaTahap();

        $tahap2->update([
            'status' => 'Selesai',
            'dibaca_pada' => now(),
            'selesai_pada' => now(),
            'catatan_penyelesaian' => 'Sudah ditindaklanjuti.',
        ]);

        Notification::assertSentTo(
            $this->kabagA,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Update Disposisi'
        );

        $surat->refresh();
        $tahap1->refresh();

        $this->assertSame('Selesai', $tahap2->status);
        $this->assertSame('Selesai', $tahap1->status);
        $this->assertNotNull($tahap1->selesai_pada);
        $this->assertSame('Selesai', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Signed')->value('id'), $surat->status_surat_id);
    }

    public function test_ubah_data_surat_masuk_lewat_form_mempertahankan_status_dan_tahap(): void
    {
        $surat = $this->kirimSuratMasukEksternal();

        // Surat sudah selesai (status teks & tahap Signed).
        $signedId = StatusSurat::where('nama', 'Signed')->value('id');
        $surat->forceFill(['status' => 'Selesai', 'status_surat_id' => $signedId])->saveQuietly();

        // Update tidak boleh mereset status/tahap yang sudah berjalan.
        $this->actingAs($this->sekretaris)
            ->put(route('panel.app.resource.update', ['surat-masuk', $surat->id]), [
                'nomor_surat' => $surat->nomor_surat,
                'nomor_agenda' => $surat->nomor_agenda,
                'tanggal_surat' => $surat->tanggal_surat->toDateString(),
                'tanggal_diterima' => $surat->tanggal_diterima->toDateString(),
                'pengirim' => $surat->pengirim,
                'perihal' => 'Perihal sudah diperbaiki',
                'sifat' => 'Biasa',
                'tujuan_user_id' => $this->direktur->id,
            ])
            ->assertRedirect(route('panel.app.resource.index', 'surat-masuk'));

        $surat->refresh();

        $this->assertSame('Perihal sudah diperbaiki', $surat->perihal);
        $this->assertSame('Selesai', $surat->status);
        $this->assertSame($signedId, $surat->status_surat_id);
    }

    // ------------------------------------------------------------------
    // Edge: isolasi data antar unit
    // ------------------------------------------------------------------

    public function test_pengguna_unit_lain_tidak_dapat_melihat_surat_dan_disposisi_internal(): void
    {
        [$surat] = $this->rantaiDuaTahap();

        // Staf Bagian B sama sekali tidak terlibat dalam surat Bagian A.
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertDontSee('SM/EXT/2026/001')
            ->assertDontSee('Undangan Rapat Koordinasi');

        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertForbidden();

        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.index', 'disposisi'))
            ->assertOk()
            ->assertDontSee('Koordinasikan dan laporkan hasilnya.');

        // Lampiran dilindungi aturan visibilitas yang sama (404, bukan 403,
        // agar keberadaan berkas tidak bocor).
        $this->actingAs($this->staffB)
            ->get(route('file.download', ['path' => $surat->file_path]))
            ->assertNotFound();
    }

    public function test_disposisi_unit_lain_terisolasi_saat_diakses_langsung_lewat_url(): void
    {
        [$surat, $tahap1] = $this->rantaiDuaTahap();

        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['disposisi', $tahap1->id]))
            ->assertForbidden();

        $this->actingAs($this->staffB)
            ->put(route('panel.app.resource.update', ['disposisi', $tahap1->id]), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $this->kabagA->id,
                'instruksi' => 'Diubah unit lain.',
                'prioritas' => 'Normal',
            ])
            ->assertForbidden();

        $this->assertSame('Mohon ditindaklanjuti sesuai bidang masing-masing.', $tahap1->fresh()->instruksi);
    }

    public function test_peran_sekretaris_dan_kepala_cabang_memiliki_izin_panel(): void
    {
        $sek = $this->buatAkun('Sekretaris Organisasi', 'uji.sekorg', 'sekretaris', $this->unitKesek->id);
        $kacab = $this->buatAkun('Kepala Cabang', 'uji.kacab', 'kepala_cabang', $this->unitDeptA->id);

        foreach ([$sek, $kacab] as $u) {
            $this->assertTrue($u->can('view_any_surat::masuk'));
            $this->assertTrue($u->can('view_any_surat::keluar'));
            $this->assertTrue($u->can('view_any_disposisi'));
        }

        $this->assertTrue($sek->can('create_surat::masuk'));
    }
}
