<?php

namespace Tests\Feature;

use App\Livewire\PublicSuratMasuk;
use App\Models\ApprovalHistory;
use App\Models\Arsip;
use App\Models\Disposisi;
use App\Models\KategoriNotaDinas;
use App\Models\NotaDinas;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use App\Notifications\CarikNotification;
use App\Services\ArsipService;
use App\Services\DigitalSignatureService;
use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BuildsOfficeOrg;
use Tests\TestCase;

/**
 * Simulasi satu perusahaan memakai aplikasi dari pihak eksternal,
 * sekretaris/TU, direksi, kepala bagian, kepala sub bagian, sampai staff.
 */
class PerusahaanAlurLengkapTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    private function suratMasukEksternal(array $override = []): SuratMasuk
    {
        $data = array_merge([
            'nomor_surat' => 'SM/EXT/2026/010',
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
            'tembusan' => 'Kepala Bagian B, Arsip',
            'file' => $this->buatPdf('undangan.pdf'),
        ], $override);

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), $data)
            ->assertRedirect(route('panel.app.resource.index', 'surat-masuk'));

        return SuratMasuk::where('nomor_surat', $data['nomor_surat'])->firstOrFail();
    }

    private function disposisi($dari, SuratMasuk $surat, $kepada, string $instruksi, string $prioritas = 'Tinggi', string $tembusan = ''): Disposisi
    {
        $this->actingAs($dari)
            ->post(route('panel.app.resource.store', 'disposisi'), [
                'surat_masuk_id' => $surat->id,
                'kepada_user_id' => $kepada->id,
                'instruksi' => $instruksi,
                'prioritas' => $prioritas,
                'tembusan' => $tembusan,
            ])
            ->assertRedirect(route('panel.app.resource.index', 'disposisi'));

        return Disposisi::where('surat_masuk_id', $surat->id)
            ->where('dari_user_id', $dari->id)
            ->latest('id')->firstOrFail();
    }

    public function test_eksternal_mengirim_surat_lewat_form_publik_lalu_diproses_panel_sekretaris(): void
    {
        $komponen = Livewire::test(PublicSuratMasuk::class);
        $jawaban = (string) ((int) $komponen->get('num1') + (int) $komponen->get('num2'));

        $komponen
            ->set('nomor_surat', 'EXT/PUB/2026/001')
            ->set('pengirim', 'Masyarakat Umum')
            ->set('perihal', 'Permohonan Informasi Publik')
            ->set('tanggal_surat', now()->toDateString())
            ->set('isi_ringkas', 'Mohon informasi tarif layanan.')
            ->set('file', $this->buatPdf('permohonan-informasi.pdf'))
            ->set('user_answer', $jawaban)
            ->call('save')
            ->assertHasNoErrors();

        $surat = SuratMasuk::where('nomor_surat', 'EXT/PUB/2026/001')->firstOrFail();

        $this->assertSame('Menunggu Verifikasi', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $surat->status_surat_id);
        $this->assertTrue(Storage::disk('local')->exists($surat->file_path));
        $this->assertStringNotContainsString('%PDF-', Storage::disk('local')->get($surat->file_path));
        $this->assertStringStartsWith('%PDF-', (string) FileEncryptionService::decrypt($surat->file_path));

        Notification::assertSentTo(
            $this->sekretaris,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Surat Masuk Baru'
        );

        // Sekretaris/TU melihat surat di daftar; staff biasa tidak (belum terdaftar/tidak dituju).
        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()->assertSee('EXT/PUB/2026/001');

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()->assertDontSee('EXT/PUB/2026/001');

        // TU/Sekretaris memverifikasi & meregistrasi: nomor agenda resmi, tujuan, status Diterima.
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.surat-masuk.registrasi', $surat->id), [
                'tujuan_user_id' => $this->direktur->id,
            ])->assertRedirect();

        $surat->refresh();
        $this->assertSame('Diterima', $surat->status);
        $this->assertSame($this->direktur->id, $surat->tujuan_user_id);
        $this->assertStringStartsWith('AG-', $surat->nomor_agenda);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $surat->status_surat_id);
    }

    public function test_alur_penuh_surat_masuk_eksternal_sampai_terarsip_otomatis(): void
    {
        $surat = $this->suratMasukEksternal();
        $this->assertSame('Kepala Bagian B, Arsip', $surat->tembusan);
        $this->assertSame(StatusSurat::where('nama', 'Review')->value('id'), $surat->status_surat_id);

        Notification::assertSentTo(
            $this->direktur,
            CarikNotification::class,
            fn (CarikNotification $n) => $n->title === 'Surat Masuk Baru'
        );

        $d1 = $this->disposisi($this->direktur, $surat, $this->kabagA, 'Tindak lanjuti ke bidang terkait.', 'Tinggi', 'Kasubbag A');
        $this->assertSame('Didisposisi', $surat->fresh()->status);
        $this->assertSame($this->kabagA->id, $surat->fresh()->tujuan_user_id);
        $this->assertSame('Kasubbag A', $d1->tembusan);

        // Re-disposisi lintas bagian: Kabag A -> Kabag B.
        $d2 = $this->disposisi($this->kabagA, $surat, $this->kabagB, 'Mohon dikoordinasikan lintas bagian.', 'Normal');
        $this->assertSame('Diteruskan', $d1->fresh()->status);
        $this->assertSame(2, (int) $d2->step);
        $this->assertSame('Diproses', $surat->fresh()->status);

        // Kabag B -> Kasubbag B.
        $d3 = $this->disposisi($this->kabagB, $surat, $this->kasubbagB, 'Tindak lanjuti di Sub Bagian 2.', 'Normal');
        $this->assertSame('Diteruskan', $d2->fresh()->status);
        $this->assertSame(3, (int) $d3->step);

        $this->actingAs($this->kasubbagB)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()->assertSee('SM/EXT/2026/010');

        $this->actingAs($this->kasubbagB)
            ->post(route('panel.app.disposisi.baca', $d3->id))
            ->assertRedirect();
        $this->assertNotNull($d3->fresh()->dibaca_pada);

        $this->actingAs($this->kasubbagB)
            ->post(route('panel.app.disposisi.selesai', $d3->id), [
                'catatan_penyelesaian' => 'Sudah dilaksanakan dan dilaporkan.',
            ])
            ->assertRedirect();

        foreach ([$d1, $d2, $d3] as $d) {
            $this->assertSame('Selesai', $d->fresh()->status);
            $this->assertNotNull($d->fresh()->selesai_pada);
        }

        $surat->refresh();
        $this->assertSame('Selesai', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Signed')->value('id'), $surat->status_surat_id);

        // Arsip otomatis terbentuk dengan metadata standar.
        $arsip = Arsip::where('surat_masuk_id', $surat->id)->firstOrFail();
        $this->assertNotNull($surat->arsip);
        $this->assertStringStartsWith('SM/', $arsip->nomor_arsip);
        $this->assertSame('Asli', $arsip->tingkat_perkembangan);
        $this->assertSame('Biasa', $arsip->sifat_arsip);
        $this->assertSame('Aktif', $arsip->status_arsip);
        $this->assertSame('Diarsipkan Otomatis', $arsip->lokasi_fisik);
        $this->assertSame($surat->file_path, $arsip->file_path);
        $this->assertSame($this->klasifikasiUji->id, $arsip->klasifikasi_arsip_id);

        // Idempoten: pemanggilan ulang tidak membuat arsip ganda.
        ArsipService::arsipkanSuratMasuk($surat);
        $this->assertSame(1, Arsip::where('surat_masuk_id', $surat->id)->count());

        // Akses arsip: sekretaris (admin) boleh, kasubbag penerima disposisi boleh,
        // staf lain di unit yang sama tetapi bukan penerima tidak boleh.
        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.show', ['arsip', $arsip->id]))->assertOk();
        $this->actingAs($this->kasubbagB)
            ->get(route('panel.app.resource.show', ['arsip', $arsip->id]))->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['arsip', $arsip->id]))->assertForbidden();

        // Unduhan lampiran lewat arsip: penerima boleh, staf luar 404.
        $this->actingAs($this->kasubbagB)
            ->get(route('file.download', ['path' => $arsip->file_path]))->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('file.download', ['path' => $arsip->file_path]))->assertNotFound();
    }

    public function test_template_resmi_surat_keluar_tte_qr_dan_arsip_otomatis(): void
    {
        // 1) Admin membuat template di halaman Template Surat (upload DOCX + field variabel).
        $this->actingAs($this->sekretaris)
            ->post(route('panel.admin.resource.store', 'template-surat'), [
                'name' => 'Template Undangan Uji',
                'kategori' => 'undangan',
                'description' => 'Undangan resmi',
                'fields' => "nama_acara|Nama Acara\nwaktu|Waktu",
                'content' => '<h3>UNDANGAN</h3><p>Nomor: [nomor_surat]</p><p>Acara: [nama_acara]</p><p>Waktu: [waktu]</p><p>Yth: [tujuan]</p><p>[penandatangan]</p>',
                'file' => UploadedFile::fake()->createWithContent('template-undangan.docx', "PK\x03\x04".str_repeat('0', 80)),
            ])
            ->assertRedirect(route('panel.admin.resource.index', 'template-surat'));

        $template = TemplateSurat::where('name', 'Template Undangan Uji')->firstOrFail();
        $this->assertSame('Undangan', $template->kategori_label);
        $this->assertSame(['nama_acara', 'waktu'], collect($template->fields)->pluck('key')->all());
        $this->assertNotNull($template->file_path);
        $this->assertTrue(Storage::disk('local')->exists($template->file_path));
        $this->assertSame('template-undangan.docx', $template->original_name);

        // Template file bisa diunduh admin.
        $this->actingAs($this->sekretaris)
            ->get(route('file.download', ['path' => $template->file_path]))->assertOk();

        // 2) Staff Sub Bagian 1 membuat Surat Keluar dari template.
        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'surat-keluar'), [
                'nomor_surat' => 'SK/UND/2026/001',
                'tanggal_surat' => '2026-12-20',
                'tujuan' => 'PT Mitra Kerja',
                'perihal' => 'Undangan Kerja Sama',
                'sifat' => 'Biasa',
                'keamanan' => 'B',
                'is_internal' => '0',
                'template_id' => $template->id,
                'template_fields' => ['nama_acara' => 'Rapat Kerja Sama Tahunan', 'waktu' => '09.00 WIB'],
                'penandatangan_id' => $this->direktur->id,
                'verifikator_id' => $this->kabagA->id,
                'isi_surat' => 'Mohon kesediaan hadir.',
                'file' => $this->buatPdf('surat-undangan.pdf'),
            ])
            ->assertRedirect(route('panel.app.resource.index', 'surat-keluar'));

        $surat = SuratKeluar::where('nomor_surat', 'SK/UND/2026/001')->firstOrFail();
        $this->assertSame('Rapat Kerja Sama Tahunan', $surat->data_template['nama_acara']);
        $this->assertStringContainsString('Nomor: SK/UND/2026/001', $surat->isi_surat);
        $this->assertStringContainsString('Acara: Rapat Kerja Sama Tahunan', $surat->isi_surat);
        $this->assertStringContainsString('Waktu: 09.00 WIB', $surat->isi_surat);
        $this->assertStringContainsString('Yth: PT Mitra Kerja', $surat->isi_surat);
        $this->assertStringContainsString('Direktur Utama', $surat->isi_surat);
        $this->assertSame('Menunggu Verifikasi', $surat->status);
        $this->assertSame(0, Arsip::where('surat_keluar_id', $surat->id)->count());

        // 2b) Verifikator (Kabag A) memverifikasi; TTE belum boleh sebelum verifikasi.
        DigitalSignatureService::generateKeyPair($this->direktur);
        $this->direktur->refresh();

        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.sign', $surat->id), ['plh' => 0])
            ->assertSessionHasErrors('tte');

        $this->actingAs($this->kabagA)
            ->post(route('panel.app.approval.verify', $surat->id), ['catatan_verifikasi' => 'Isi sesuai.'])
            ->assertRedirect();
        $surat->refresh();
        $this->assertNotNull($surat->verified_at);
        $this->assertSame($this->kabagA->id, $surat->verified_by_id);
        $this->assertSame('Menunggu TTD', $surat->status);

        // 3) Direktur menandatangani TTE (kunci asli).
        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.sign', $surat->id), ['plh' => 0])
            ->assertRedirect();

        $surat->refresh();
        $this->assertSame('Selesai', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Signed')->value('id'), $surat->status_surat_id);
        $this->assertNotNull($surat->signature_hash);
        $this->assertNotNull($surat->signed_at);
        $this->assertSame($this->direktur->id, $surat->actual_signer_id);

        $this->assertDatabaseHas('approval_histories', [
            'document_type' => SuratKeluar::class,
            'document_id' => $surat->id,
            'aksi' => 'ditandatangani',
            'actor_id' => $this->direktur->id,
        ]);

        // 4) Verifikasi QR publik valid.
        $this->get(route('val.document', $surat->qr_code))
            ->assertOk()
            ->assertViewHas('isValid', true);

        // 5) Arsip otomatis dari legalisasi TTE.
        // 4b) Pengiriman surat dicatat terpisah setelah TTE.
        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.kirim', $surat->id), [
                'sent_to' => 'PT Mitra Kerja',
                'delivery_method' => 'Email',
            ])->assertRedirect();
        $surat->refresh();
        $this->assertNotNull($surat->sent_at);
        $this->assertSame('PT Mitra Kerja', $surat->sent_to);
        $this->assertSame('Email', $surat->delivery_method);
        $this->assertSame('Terkirim', $surat->status);

        $arsip = Arsip::where('surat_keluar_id', $surat->id)->firstOrFail();
        $this->assertStringStartsWith('SK/', $arsip->nomor_arsip);
        $this->assertSame('Biasa', $arsip->sifat_arsip);
        $this->assertSame($surat->file_path, $arsip->file_path);
        $this->assertSame('Aktif', $arsip->status_arsip);

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['arsip', $arsip->id]))->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['arsip', $arsip->id]))->assertForbidden();
        $this->actingAs($this->staffA)
            ->get(route('file.download', ['path' => $arsip->file_path]))->assertOk();
    }

    public function test_surat_keluar_revisi_dan_guard_tte_dari_draft(): void
    {
        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'surat-keluar'), [
                'nomor_surat' => 'SK/REV/2026/001',
                'tanggal_surat' => '2026-12-20',
                'tujuan' => 'PT Contoh',
                'perihal' => 'Surat Perbaikan',
                'sifat' => 'Biasa',
                'is_internal' => '0',
                'penandatangan_id' => $this->direktur->id,
                'isi_surat' => 'Isi awal.',
            ])->assertRedirect();

        $surat = SuratKeluar::where('nomor_surat', 'SK/REV/2026/001')->firstOrFail();

        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.return', $surat->id), [
                'alasan' => 'Lengkapi alamat tujuan.',
            ])->assertRedirect();

        $surat->refresh();
        $this->assertSame('Revisi', $surat->status);
        $this->assertSame(StatusSurat::where('nama', 'Draft')->value('id'), $surat->status_surat_id);
        $this->assertSame(0, Arsip::where('surat_keluar_id', $surat->id)->count());

        // Tidak boleh ditandatangani dari tahap Draft.
        DigitalSignatureService::generateKeyPair($this->direktur);
        $this->direktur->refresh();
        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.sign', $surat->id), ['plh' => 0])
            ->assertSessionHasErrors('tte');
        $this->assertNull($surat->fresh()->signature_hash);
        $this->assertSame(0, Arsip::where('surat_keluar_id', $surat->id)->count());
    }

    public function test_nota_dinas_dari_draft_diajukan_disetujui_ditolak_dan_terarsip(): void
    {
        $kategori = KategoriNotaDinas::create([
            'kode' => 'ND',
            'name' => 'Nota Dinas Umum',
            'description' => 'Nota dinas internal',
            'nilai_guna' => 'hukum',
            'klasifikasi_kode' => 'ND',
            'aktif' => true,
        ]);

        // Staff membuat nota dinas.
        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'nota-dinas'), [
                'nomor_nota' => 'ND/2026/001',
                'tanggal' => '2026-12-20',
                'perihal' => 'Permohonan Koordinasi Anggaran',
                'jenis' => 'permohonan_pengajuan',
                'kategori_nota_dinas_id' => $kategori->id,
                'tujuan_user_id' => $this->kasubbagA->id,
                'isi_nota' => 'Mohon koordinasi terkait anggaran kegiatan.',
                'file' => $this->buatPdf('nota-dinas.pdf'),
            ])->assertSessionHasNoErrors()->assertRedirect();

        $nota = NotaDinas::where('nomor_nota', 'ND/2026/001')->firstOrFail();
        $this->assertSame('Draft', $nota->status);
        $this->assertSame('Permohonan / Pengajuan', $nota->jenis_label);

        // Visibilitas: pembuat dan tujuan boleh, staff lain tidak.
        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.index', 'nota-dinas'))->assertOk()->assertSee('ND/2026/001');
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.index', 'nota-dinas'))->assertOk()->assertDontSee('ND/2026/001');
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['nota-dinas', $nota->id]))->assertForbidden();

        $this->actingAs($this->staffA)
            ->get(route('file.download', ['path' => $nota->file_path]))->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('file.download', ['path' => $nota->file_path]))->assertNotFound();

        // Ajukan.
        $this->actingAs($this->staffA)
            ->post(route('panel.app.nota-dinas.submit', $nota->id))->assertRedirect();
        $this->assertSame('Diajukan', $nota->fresh()->status);

        // Staff lain tidak boleh menyetujui.
        $this->actingAs($this->staffB)
            ->post(route('panel.app.nota-dinas.approve', $nota->id))->assertForbidden();
        $this->assertSame('Diajukan', $nota->fresh()->status);

        // Penerima/verifikator (Kasubbag) menyetujui -> otomatis terarsip.
        $this->actingAs($this->kasubbagA)
            ->post(route('panel.app.nota-dinas.approve', $nota->id), [
                'catatan_verifikator' => 'Disetujui untuk ditindaklanjuti.',
            ])->assertRedirect();

        $nota->refresh();
        $this->assertSame('Disetujui', $nota->status);
        $this->assertSame('Disetujui untuk ditindaklanjuti.', $nota->catatan_verifikator);
        $this->assertNotNull($nota->qr_code);
        $this->assertNotNull($nota->signature_hash);
        $this->assertNotNull($nota->signed_at);
        $this->assertSame($this->kasubbagA->id, $nota->actual_signer_id);
        $this->get(route('val.nota', $nota->qr_code))->assertOk()->assertViewHas('isValid', true);
        $this->assertDatabaseHas('approval_histories', [
            'document_type' => NotaDinas::class,
            'document_id' => $nota->id,
            'aksi' => 'disetujui',
        ]);

        $arsip = Arsip::where('nota_dinas_id', $nota->id)->firstOrFail();
        $this->assertStringStartsWith('ND/', $arsip->nomor_arsip);
        $this->assertSame($nota->file_path, $arsip->file_path);
        $this->assertNotNull($nota->arsip);

        // Jalur penolakan.
        $this->actingAs($this->kabagA)
            ->post(route('panel.app.resource.store', 'nota-dinas'), [
                'nomor_nota' => 'ND/2026/002',
                'tanggal' => '2026-12-20',
                'perihal' => 'Pengajuan Cuti',
                'jenis' => 'permohonan_pengajuan',
                'kategori_nota_dinas_id' => $kategori->id,
                'tujuan_user_id' => $this->direktur->id,
                'isi_nota' => 'Mohon izin cuti.',
            ])->assertRedirect();
        $nota2 = NotaDinas::where('nomor_nota', 'ND/2026/002')->firstOrFail();
        $this->actingAs($this->kabagA)->post(route('panel.app.nota-dinas.submit', $nota2->id))->assertRedirect();
        $this->actingAs($this->direktur)
            ->post(route('panel.app.nota-dinas.reject', $nota2->id), ['catatan_verifikator' => 'Belum memenuhi syarat.'])
            ->assertRedirect();
        $nota2->refresh();
        $this->assertSame('Ditolak', $nota2->status);
        $this->assertSame('Belum memenuhi syarat.', $nota2->catatan_verifikator);
        $this->assertSame(0, Arsip::where('nota_dinas_id', $nota2->id)->count());
    }
}
