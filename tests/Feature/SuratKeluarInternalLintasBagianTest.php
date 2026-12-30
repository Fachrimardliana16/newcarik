<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\Disposisi;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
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
 * Skenario 2 — Surat internal lintas bagian (Sub Bagian 1 Bagian A ke
 * Sub Bagian 2 Bagian B) dan edge case terkait.
 *
 * Implementasi aktual yang diuji:
 * - Sub Bagian 1 membuat Surat Keluar (status default 'Menunggu TTD', tahap Review);
 * - Direktur hanya boleh mendisposisikan ke Kepala Bagian (bukan langsung Kasubbag);
 * - Kepala Bagian B meneruskan ke Kepala Sub Bagian 2;
 * - aksi pengembalian/revisi hanya tersedia untuk Surat Keluar (ApprovalController::return).
 *
 * KETIDAKSESUAIAN yang ditemukan (detail di laporan):
 * - belum ada alur/endpoint registrasi Surat Keluar menjadi Surat Masuk internal;
 * - schema tidak punya kolom penghubung (mis. surat_masuks.surat_keluar_id);
 * - lampiran tidak memakai satu sumber file: harus diunggah ulang (duplikat);
 * - form surat keluar tidak menyimpan is_internal / tujuan_user_id;
 * - tidak ada aksi penolakan/pengembalian untuk Surat Masuk.
 */
class SuratKeluarInternalLintasBagianTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    private function kirimSuratKeluarInternal(array $override = []): SuratKeluar
    {
        $data = array_merge([
            'nomor_surat' => 'ND/INT/2026/001',
            'tanggal_surat' => '2026-12-20',
            'tujuan' => 'Sub Bagian 2 — Bagian B',
            'perihal' => 'Nota Dinas Koordinasi Internal',
            'jenis_naskah' => 'nota-dinas',
            'is_internal' => '1',
            'sifat' => 'Biasa',
            'penandatangan_id' => $this->direktur->id,
            'isi_surat' => 'Mohon koordinasi tindak lanjut kegiatan lintas bagian.',
            'file' => $this->buatPdf('nota-dinas.pdf'),
        ], $override);

        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'surat-keluar'), $data)
            ->assertRedirect(route('panel.app.resource.index', 'surat-keluar'));

        return SuratKeluar::where('nomor_surat', $data['nomor_surat'])->firstOrFail();
    }

    private function kirimSuratMasukInternal(array $override = []): SuratMasuk
    {
        $data = array_merge([
            'nomor_surat' => 'SM/INT/2026/001',
            'tanggal_surat' => '2026-12-20',
            'pengirim' => 'Sub Bagian 1 — Bagian A',
            'perihal' => 'Tindak Lanjut Nota Dinas Internal',
            'sifat' => 'Biasa',
            'tujuan_user_id' => $this->direktur->id,
            'isi_ringkas' => 'Registrasi surat internal dari Sub Bagian 1.',
            'file' => $this->buatPdf('surat-internal.pdf'),
        ], $override);

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), $data)
            ->assertRedirect(route('panel.app.resource.index', 'surat-masuk'));

        return SuratMasuk::where('nomor_surat', $data['nomor_surat'])->firstOrFail();
    }

    private function registrasiOlehSekretaris(SuratKeluar $suratKeluar): SuratMasuk
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.surat-keluar.registrasi', $suratKeluar->id))
            ->assertRedirect();

        return SuratMasuk::where('surat_keluar_id', $suratKeluar->id)->firstOrFail();
    }

    private function disposisi(User $dari, SuratMasuk $surat, User $kepada, string $instruksi, string $prioritas = 'Tinggi'): Disposisi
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

    // ------------------------------------------------------------------
    // Aktor 1 — Sub Bagian 1 (Bagian A) membuat Surat Keluar
    // ------------------------------------------------------------------

    public function test_sub_bagian_1_membuat_surat_keluar_internal_dengan_lampiran_pdf(): void
    {
        $surat = $this->kirimSuratKeluarInternal();

        $this->assertSame($this->staffA->id, $surat->created_by);
        $this->assertSame('Sub Bagian 2 — Bagian B', $surat->tujuan);
        $this->assertSame('nota-dinas', $surat->jenis_naskah);
        $this->assertTrue((bool) $surat->is_internal);
        $this->assertSame('ND/INT/2026/001', $surat->nomor_surat);

        // Status aktual: ResourceController memberi default 'Menunggu TTD'
        // dan tahap Review (bukan istilah "menunggu registrasi Sekretaris").
        $this->assertSame('Menunggu TTD', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $surat->status_surat_id);

        // Lampiran tersimpan terenkripsi dan dapat didekripsi kembali.
        $this->assertNotNull($surat->file_path);
        $this->assertSame('nota-dinas.pdf', $surat->original_name);
        $this->assertTrue(Storage::disk('local')->exists($surat->file_path));

        $raw = Storage::disk('local')->get($surat->file_path);
        $this->assertStringNotContainsString('%PDF-', $raw);
        $this->assertStringStartsWith('%PDF-', (string) FileEncryptionService::decrypt($surat->file_path));

        // QR validasi dibuat otomatis oleh observer.
        $this->assertNotEmpty($surat->qr_code);
        $this->assertTrue(Storage::disk('public')->exists('qr-codes/'.$surat->id.'.png'));

        Notification::assertSentTo(
            $this->sekretaris,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Surat Keluar Dibuat'
        );
    }

    // ------------------------------------------------------------------
    // Aktor 2 — Verifikasi/registrasi Sekretaris (batasan implementasi)
    // ------------------------------------------------------------------

    public function test_sekretaris_meregistrasi_surat_keluar_menjadi_surat_masuk_internal_dengan_sumber_lampiran_sama(): void
    {
        $suratKeluar = $this->kirimSuratKeluarInternal();

        $this->assertSame(0, SuratMasuk::count());
        $this->assertArrayHasKey('is_internal', config('panel.panels.app.resources.surat-keluar.fields'));

        $suratMasuk = $this->registrasiOlehSekretaris($suratKeluar);

        // Relasi dua arah tersimpan.
        $this->assertSame($suratKeluar->id, $suratMasuk->surat_keluar_id);
        $this->assertSame($suratMasuk->id, $suratKeluar->fresh()->suratMasuk->id);
        $this->assertSame($suratMasuk->id, $suratMasuk->fresh()->suratKeluar->id);

        // Satu sumber lampiran: path & metadata sama, tidak ada file kedua.
        $this->assertSame($suratKeluar->file_path, $suratMasuk->file_path);
        $this->assertSame($suratKeluar->file_hash, $suratMasuk->file_hash);
        $this->assertSame($suratKeluar->original_name, $suratMasuk->original_name);
        $this->assertCount(1, Storage::disk('local')->allFiles());

        // Surat masuk masuk antrean Direksi dengan tahap awal Review.
        $this->assertSame($this->direktur->id, $suratMasuk->tujuan_user_id);
        $this->assertSame('Diterima', $suratMasuk->status);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $suratMasuk->status_surat_id);
        $this->assertNotEmpty($suratMasuk->nomor_agenda);
        $this->assertSame('Terkirim', $suratKeluar->fresh()->status);

        // Registrasi ganda ditolak.
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.surat-keluar.registrasi', $suratKeluar->id))
            ->assertSessionHasErrors('registrasi');

        $this->assertSame(1, SuratMasuk::where('surat_keluar_id', $suratKeluar->id)->count());

        // Direksi dapat membuka surat masuk hasil registrasi.
        $this->actingAs($this->direktur)
            ->get(route('panel.app.resource.show', ['surat-masuk', $suratMasuk->id]))
            ->assertOk()
            ->assertSee('Nota Dinas Koordinasi Internal')
            ->assertSee($suratKeluar->nomor_surat);
    }

    // ------------------------------------------------------------------
    // Aktor 3 & 4 — Direksi, Kepala Bagian B, Sub Bagian 2
    // ------------------------------------------------------------------

    public function test_direksi_tidak_dapat_melompati_kepala_bagian_ke_kepala_sub_bagian(): void
    {
        $surat = $this->kirimSuratMasukInternal();

        $this->actingAs($this->direktur)
            ->post(route('panel.app.resource.store', 'disposisi'), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $this->kasubbagB->id,
                'instruksi' => 'Langsung ke Kasubbag B.',
                'prioritas' => 'Tinggi',
            ])
            ->assertSessionHasErrors('kepada_user_id');

        $this->assertSame(0, Disposisi::count());
    }

    public function test_alur_disposisi_direksi_ke_bagian_b_lalu_ke_sub_bagian_2(): void
    {
        $suratKeluar = $this->kirimSuratKeluarInternal();
        $surat = $this->registrasiOlehSekretaris($suratKeluar);

        // Direktur -> Kepala Bagian B.
        $tahap1 = $this->disposisi(
            $this->direktur,
            $surat,
            $this->kabagB,
            'Mohon diteruskan ke Sub Bagian 2.'
        );

        $this->assertSame($this->unitDeptB->id, $tahap1->kepada_unit_id);

        Notification::assertSentTo(
            $this->kabagB,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Disposisi Baru'
        );

        $this->actingAs($this->kabagB)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertSee($surat->nomor_surat);

        // Kepala Bagian B -> Kepala Sub Bagian 2.
        $tahap2 = $this->disposisi(
            $this->kabagB,
            $surat,
            $this->kasubbagB,
            'Tindak lanjuti di Sub Bagian 2.',
            'Normal'
        );

        $this->assertSame($this->unitDeptB->id, $tahap2->dari_unit_id);
        $this->assertSame($this->unitSubB->id, $tahap2->kepada_unit_id);
        $this->assertSame(2, (int) $tahap2->step);

        Notification::assertSentTo(
            $this->kasubbagB,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Disposisi Baru'
        );

        // Sub Bagian 2 melihat surat di daftar Surat Masuk lengkap dengan
        // disposisi masuk dari Direksi (lewat Kepala Bagian B).
        $this->actingAs($this->kasubbagB)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertSee($surat->nomor_surat);

        $this->actingAs($this->kasubbagB)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk()
            ->assertSee('Nota Dinas Koordinasi Internal')
            ->assertSee('Sub Bagian 1');

        $this->actingAs($this->kasubbagB)
            ->get(route('panel.app.resource.index', 'disposisi'))
            ->assertOk()
            ->assertSee('Tindak lanjuti di Sub Bagian 2.')
            ->assertDontSee('Mohon diteruskan ke Sub Bagian 2.');

        $riwayat = $surat->disposisis()->orderBy('id')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame($this->direktur->id, $riwayat[0]->dari_user_id);
        $this->assertSame($this->kabagB->id, $riwayat[0]->kepada_user_id);
        $this->assertSame($this->kabagB->id, $riwayat[1]->dari_user_id);
        $this->assertSame($this->kasubbagB->id, $riwayat[1]->kepada_user_id);

        // Aktor 4 menyelesaikan tindak lanjut: seluruh rantai & surat masuk
        // selesai, dan status Surat Keluar pengirim ikut ter-update sehingga
        // dapat dipantau oleh pengirim maupun Sekretaris.
        $this->actingAs($this->kasubbagB)
            ->post(route('panel.app.disposisi.selesai', $tahap2->id), [
                'catatan_penyelesaian' => 'Selesai ditindaklanjuti.',
            ])
            ->assertRedirect();

        $this->assertSame('Selesai', $tahap2->fresh()->status);
        $this->assertSame('Selesai', $tahap1->fresh()->status);
        $this->assertSame('Selesai', $surat->fresh()->status);
        $this->assertSame('Selesai', $suratKeluar->fresh()->status);
        $this->assertSame(StatusSurat::where('nama', 'Signed')->value('id'), $surat->fresh()->status_surat_id);

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-keluar', $suratKeluar->id]))
            ->assertOk();
    }

    // ------------------------------------------------------------------
    // Edge: isolasi data pengirim terhadap disposisi internal bagian lain
    // ------------------------------------------------------------------

    public function test_pengirim_surat_keluar_hanya_melihat_suratnya_dan_tidak_melihat_isi_disposisi_bagian_b(): void
    {
        $suratKeluar = $this->kirimSuratKeluarInternal();
        $suratMasuk = $this->kirimSuratMasukInternal();
        $this->disposisi($this->direktur, $suratMasuk, $this->kabagB, 'Mohon diteruskan ke Sub Bagian 2.');
        $this->disposisi($this->kabagB, $suratMasuk, $this->kasubbagB, 'Tindak lanjuti di Sub Bagian 2.', 'Normal');

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.index', 'surat-keluar'))
            ->assertOk()
            ->assertSee('ND/INT/2026/001');

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-keluar', $suratKeluar->id]))
            ->assertOk();

        // Pengirim tidak boleh membaca surat masuk/disposisi internal Bagian B.
        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertDontSee('SM/INT/2026/001')
            ->assertDontSee('Tindak Lanjut Nota Dinas Internal');

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $suratMasuk->id]))
            ->assertForbidden();

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.index', 'disposisi'))
            ->assertOk()
            ->assertDontSee('Tindak lanjuti di Sub Bagian 2.');

        $this->actingAs($this->staffA)
            ->get(route('file.download', ['path' => $suratMasuk->file_path]))
            ->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Edge: alur revisi / pengembalian
    // ------------------------------------------------------------------

    public function test_direksi_mengembalikan_surat_keluar_ke_status_revisi_draft(): void
    {
        $surat = $this->kirimSuratKeluarInternal();

        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.return', $surat->id), [
                'alasan' => 'Data penerima belum lengkap, mohon dilengkapi.',
            ])
            ->assertRedirect();

        $surat->refresh();

        $this->assertSame('Revisi', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $surat->status_surat_id);
        $this->assertSame('Data penerima belum lengkap, mohon dilengkapi.', $surat->catatan_revisi);
        $this->assertNull($surat->signature_hash);
        $this->assertNull($surat->signed_at);

        $this->assertDatabaseHas('approval_histories', [
            'document_type' => SuratKeluar::class,
            'document_id' => $surat->id,
            'aksi' => 'dikembalikan',
            'actor_id' => $this->direktur->id,
        ]);

        /** @var ApprovalHistory $riwayat */
        $riwayat = ApprovalHistory::where('document_id', $surat->id)
            ->where('aksi', 'dikembalikan')
            ->firstOrFail();
        $this->assertSame('Data penerima belum lengkap, mohon dilengkapi.', $riwayat->catatan);
    }

    public function test_sekretaris_admin_dapat_mengembalikan_surat_keluar(): void
    {
        $surat = $this->kirimSuratKeluarInternal();

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.approval.return', $surat->id), [
                'alasan' => 'Dikembalikan oleh sekretariat untuk perbaikan.',
            ])
            ->assertRedirect();

        $surat->refresh();
        $this->assertSame('Revisi', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $surat->status_surat_id);
    }

    public function test_pengirim_yang_bukan_penandatangan_tidak_dapat_mengembalikan_surat(): void
    {
        $surat = $this->kirimSuratKeluarInternal();

        $this->actingAs($this->staffA)
            ->post(route('panel.app.approval.return', $surat->id), [
                'alasan' => 'Saya ingin mengembalikan sendiri.',
            ])
            ->assertForbidden();

        $surat->refresh();
        $this->assertSame('Menunggu TTD', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $surat->status_surat_id);
        $this->assertNull($surat->catatan_revisi);
    }

    public function test_direksi_mengembalikan_surat_masuk_internal_dan_surat_keluar_pengirim_ikut_revisi(): void
    {
        $suratKeluar = $this->kirimSuratKeluarInternal();
        $surat = $this->registrasiOlehSekretaris($suratKeluar);

        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.return-masuk', $surat->id), [
                'alasan' => 'Data kurang lengkap, mohon diperbaiki.',
            ])
            ->assertRedirect();

        $surat->refresh();
        $suratKeluar->refresh();

        $this->assertSame('Dikembalikan', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $surat->status_surat_id);

        $this->assertSame('Revisi', $suratKeluar->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $suratKeluar->status_surat_id);
        $this->assertSame('Data kurang lengkap, mohon diperbaiki.', $suratKeluar->catatan_revisi);

        $this->assertDatabaseHas('approval_histories', [
            'document_type' => SuratMasuk::class,
            'document_id' => $surat->id,
            'aksi' => 'dikembalikan',
            'actor_id' => $this->direktur->id,
        ]);
        $this->assertDatabaseHas('approval_histories', [
            'document_type' => SuratKeluar::class,
            'document_id' => $suratKeluar->id,
            'aksi' => 'dikembalikan',
            'actor_id' => $this->direktur->id,
        ]);
    }
}
