<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\KategoriNotaDinas;
use App\Models\NotaDinas;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use App\Notifications\CarikNotification;
use App\Services\FileEncryptionService;
use Database\Seeders\TemplateSuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsOfficeOrg;
use Tests\TestCase;

/**
 * Uji kesenjangan SRIKANDI yang ditutup: SKKAD, tembusan tertaut, TTE nota
 * dinas, mail-merge DOCX, verifikasi/kirim surat keluar, dsb.
 */
class SrikandiComplianceTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    private function suratMasuk(array $override = []): SuratMasuk
    {
        return SuratMasuk::create(array_merge([
            'nomor_surat' => 'SM/SKKAD/001',
            'nomor_agenda' => 'AG-SKKAD-'.uniqid(),
            'tanggal_surat' => now()->toDateString(),
            'tanggal_diterima' => now()->toDateString(),
            'pengirim' => 'Instansi',
            'perihal' => 'Naskah Uji',
            'sifat' => 'Biasa',
            'keamanan' => 'B',
            'status' => 'Diterima',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
            'created_by' => $this->kabagA->id,
            'tujuan_user_id' => $this->kabagA->id,
        ], $override));
    }

    public function test_skkad_membatasi_akses_berdasarkan_tingkat_keamanan(): void
    {
        $rahasia = $this->suratMasuk([
            'nomor_surat' => 'SM/RAHASIA/001',
            'keamanan' => 'R',
        ]);

        // Staff (clearance TK) tidak boleh membuka meski dalam lingkup; Kabag & Direktur boleh.
        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $rahasia->id]))
            ->assertForbidden();
        $this->actingAs($this->kabagA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $rahasia->id]))
            ->assertOk();
        $this->actingAs($this->direktur)
            ->get(route('panel.app.resource.show', ['surat-masuk', $rahasia->id]))
            ->assertOk();
        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.show', ['surat-masuk', $rahasia->id]))
            ->assertOk();

        // Terbatas (TK): staff yang ditembusi boleh, staff lain tidak.
        $terbatas = $this->suratMasuk([
            'nomor_surat' => 'SM/TERBATAS/001',
            'keamanan' => 'TK',
            'tujuan_user_id' => $this->direktur->id,
            'tembusan' => $this->staffA->name,
        ]);
        \App\Support\TembusanSync::sync($terbatas, $terbatas->tembusan);

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $terbatas->id]))
            ->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['surat-masuk', $terbatas->id]))
            ->assertForbidden();
    }

    public function test_nota_dinas_tembusan_tertaut_dan_tte_qr_valid(): void
    {
        $kategori = KategoriNotaDinas::create([
            'kode' => 'ND',
            'name' => 'Nota Dinas Umum',
            'description' => 'Nota dinas internal',
            'nilai_guna' => 'hukum',
            'klasifikasi_kode' => 'ND',
            'aktif' => true,
        ]);

        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'nota-dinas'), [
                'nomor_nota' => 'ND/TEMBUSAN/001',
                'tanggal' => now()->toDateString(),
                'perihal' => 'Koordinasi Tembusan',
                'jenis' => 'koordinasi',
                'kategori_nota_dinas_id' => $kategori->id,
                'tujuan_user_id' => $this->kasubbagA->id,
                'isi_nota' => 'Mohon koordinasi.',
                'tembusan' => $this->staffB->name,
            ])->assertSessionHasNoErrors()->assertRedirect();

        $nota = NotaDinas::where('nomor_nota', 'ND/TEMBUSAN/001')->firstOrFail();

        $this->assertTrue($nota->tembusanUsers()->where('users.id', $this->staffB->id)->exists());
        Notification::assertSentTo($this->staffB, CarikNotification::class,
            fn ($n) => $n->title === 'Tembusan Naskah');
        $this->actingAs($this->staffB)
            ->get(route('panel.app.resource.show', ['nota-dinas', $nota->id]))
            ->assertOk();

        $this->actingAs($this->staffA)->post(route('panel.app.nota-dinas.submit', $nota->id))->assertRedirect();
        $this->actingAs($this->kasubbagA)->post(route('panel.app.nota-dinas.approve', $nota->id))->assertRedirect();

        $nota->refresh();
        $this->assertSame('Disetujui', $nota->status);
        $this->assertNotNull($nota->qr_code);
        $this->assertNotNull($nota->signature_hash);
        Notification::assertSentTo($this->staffB, CarikNotification::class,
            fn ($n) => $n->title === 'Tembusan Nota Dinas Disetujui');

        $this->get(route('val.nota', $nota->qr_code))->assertOk()->assertViewHas('isValid', true);
    }

    public function test_mail_merge_docx_template_resmi_menghasilkan_dokumen_terisi(): void
    {
        $this->seed(TemplateSuratSeeder::class);
        $template = TemplateSurat::where('kategori', 'undangan')->firstOrFail();

        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'surat-keluar'), [
                'nomor_surat' => 'SK/MERGE/2026/001',
                'tanggal_surat' => now()->toDateString(),
                'tujuan' => 'PT Mitra Kerja',
                'perihal' => 'Undangan Kerja Sama',
                'sifat' => 'Biasa',
                'keamanan' => 'B',
                'is_internal' => '0',
                'template_id' => $template->id,
                'template_fields' => [
                    'nama_acara' => 'Rapat Kerja Tahunan',
                    'hari_tanggal' => 'Senin, 5 Januari 2027',
                    'waktu' => '09.00 WIB',
                    'tempat' => 'Aula Utama',
                ],
                'penandatangan_id' => $this->direktur->id,
                'isi_surat' => 'Mohon kesediaan hadir.',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $surat = SuratKeluar::where('nomor_surat', 'SK/MERGE/2026/001')->firstOrFail();
        $this->assertNotNull($surat->dokumen_template_path);
        $this->assertTrue(Storage::disk('local')->exists($surat->dokumen_template_path));

        $bytes = (string) FileEncryptionService::decrypt($surat->dokumen_template_path);
        $this->assertStringStartsWith('PK', $bytes);

        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, $bytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertStringContainsString('Rapat Kerja Tahunan', $xml);
        $this->assertStringContainsString('SK/MERGE/2026/001', $xml);
        $this->assertStringNotContainsString('[nama_acara]', $xml);

        $this->actingAs($this->staffA)
            ->get(route('file.download', ['path' => $surat->dokumen_template_path]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    public function test_arsip_otomatis_menyimpan_checksum_dan_ekspor_paket_zip(): void
    {
        $stored = FileEncryptionService::store($this->buatPdf('naskah.pdf'), 'uji');
        $surat = $this->suratMasuk([
            'nomor_surat' => 'SM/CHECKSUM/001',
            'status' => 'Diterima',
            'file_path' => $stored['path'],
            'original_name' => 'naskah.pdf',
            'mime_type' => 'application/pdf',
        ]);
        $surat->update(['status' => 'Selesai']);

        $arsip = Arsip::where('surat_masuk_id', $surat->id)->firstOrFail();
        $this->assertNotNull($arsip->checksum);
        $this->assertSame(
            hash('sha256', (string) FileEncryptionService::decrypt($stored['path'])),
            $arsip->checksum
        );

        $response = $this->actingAs($this->sekretaris)
            ->get(route('panel.app.arsip.ekspor-paket', $arsip->id));
        $response->assertOk();
        $this->assertSame('application/zip', $response->headers->get('Content-Type'));

        $tmp = tempnam(sys_get_temp_dir(), 'pkg');
        file_put_contents($tmp, $response->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $this->assertSame($arsip->nomor_arsip, $manifest['nomor_arsip']);
        $this->assertStringContainsString('CHECKSUM/001', $manifest['nomor_arsip']);
        $this->assertSame($arsip->checksum, $manifest['checksum_tersimpan']);
        $this->assertTrue($manifest['checksum_terverifikasi']);
        $this->assertSame('naskah.pdf', $manifest['berkas']['nama']);
        $this->assertStringStartsWith('%PDF-', (string) $zip->getFromName('berkas/naskah.pdf'));
        $zip->close();
        @unlink($tmp);
    }

    public function test_penyerahan_arsip_permanen_dengan_berita_acara(): void
    {
        $klas = $this->klasifikasiUji;
        $klas->update(['nasib_akhir' => 'Permanen']);
        \App\Models\JadwalRetensiArsip::create([
            'klasifikasi_arsip_id' => $klas->id,
            'retensi_aktif' => 2,
            'retensi_inaktif' => 3,
            'keterangan_penyusutan' => 'Permanen',
        ]);

        $arsip = Arsip::create([
            'klasifikasi_arsip_id' => $klas->id,
            'nomor_arsip' => 'ARS/PERM/001',
            'nama_berkas' => 'Berkas Permanen',
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Biasa',
            'tanggal_cipta' => now()->toDateString(),
            'status_arsip' => 'Aktif',
        ]);

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.arsip.pindah-inaktif', $arsip->id))
            ->assertRedirect();
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.arsip.serahkan', $arsip->id), [
                'berita_acara_nomor' => 'BA-PERM/2026/001',
                'berita_acara_tanggal' => now()->toDateString(),
            ])->assertRedirect();

        $arsip->refresh();
        $this->assertSame('Permanen', $arsip->status_arsip);
        $this->assertSame('BA-PERM/2026/001', $arsip->berita_acara_nomor);
        $this->assertNotNull($arsip->diserahkan_pada);
    }
}
