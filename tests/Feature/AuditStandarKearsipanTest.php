<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\JadwalRetensiArsip;
use App\Models\Splaner;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use App\Models\User;
use App\Services\ArsipService;
use App\Services\FileEncryptionService;
use Database\Seeders\TemplateSuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\BuildsOfficeOrg;
use Tests\TestCase;

/**
 * Audit standar kearsipan & SRIKANDI (acuan: UU 43/2009, PerANRI 4/2021,
 * PerANRI 5/2021, KepmenPANRB 679/2020, NSPK: Tata Naskah Dinas, Klasifikasi
 * Arsip, JRA, SKKAD, Pedoman Pengelolaan Arsip Dinamis).
 *
 * Test yang ditandai KETIDAKSESUAIAN mengunci perilaku saat ini agar gap
 * terlihat jelas di laporan audit.
 */
class AuditStandarKearsipanTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    public function test_template_surat_resmi_tersedia_untuk_semua_jenis_dengan_file_docx(): void
    {
        $this->seed(TemplateSuratSeeder::class);

        $templates = TemplateSurat::whereNotNull('file_path')->get();

        foreach (array_keys(TemplateSurat::KATEGORI) as $kategori) {
            $this->assertTrue($templates->contains('kategori', $kategori), "Kategori {$kategori} belum punya template");
        }

        foreach ($templates as $template) {
            $this->assertTrue(Storage::disk('local')->exists($template->file_path));
            $this->assertStringStartsWith('PK', (string) FileEncryptionService::decrypt($template->file_path), 'File harus DOCX valid');
            $this->assertStringEndsWith('.docx', (string) $template->original_name);
            $this->assertNotEmpty($template->fields);
        }
    }

    public function test_arsip_digital_standar_menyimpan_metadata_menolak_duplikat_dan_tanpa_berkas(): void
    {
        $payload = [
            'nomor_arsip' => 'ARS/2026/001',
            'judul' => 'Laporan Tahunan 2025',
            'kategori' => 'Laporan',
            'klasifikasi_arsip_id' => $this->klasifikasiUji->id,
            'deskripsi' => 'Laporan pertanggungjawaban tahunan.',
            'tanggal_arsip' => '2026-12-20',
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Terbatas',
            'status_arsip' => 'Aktif',
            'lokasi_fisik' => 'Ruang Arsip 1',
            'file' => $this->buatPdf('laporan-tahunan.pdf'),
        ];

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'arsip-digital'), $payload)
            ->assertRedirect(route('panel.app.resource.index', 'arsip-digital'));

        $arsip = \App\Models\ArsipDigital::where('nomor_arsip', 'ARS/2026/001')->firstOrFail();
        $this->assertSame('Laporan Tahunan 2025', $arsip->judul);
        $this->assertSame('Laporan', $arsip->kategori);
        $this->assertSame($this->klasifikasiUji->id, $arsip->klasifikasi_arsip_id);
        $this->assertSame('Asli', $arsip->tingkat_perkembangan);
        $this->assertSame('Terbatas', $arsip->sifat_arsip);
        $this->assertSame('Aktif', $arsip->status_arsip);
        $this->assertSame('Ruang Arsip 1', $arsip->lokasi_fisik);
        $this->assertSame($this->sekretaris->id, $arsip->uploaded_by);
        $this->assertSame('laporan-tahunan.pdf', $arsip->original_name);
        $this->assertSame('application/pdf', $arsip->mime_type);
        $this->assertGreaterThan(0, (int) $arsip->original_size);
        $this->assertTrue(Storage::disk('local')->exists($arsip->file_path));
        $this->assertStringStartsWith('%PDF-', (string) FileEncryptionService::decrypt($arsip->file_path));

        $this->actingAs($this->sekretaris)
            ->get(route('file.download', ['path' => $arsip->file_path]))->assertOk();
        $this->actingAs($this->staffB)
            ->get(route('file.download', ['path' => $arsip->file_path]))->assertNotFound();

        // Duplikat nomor arsip ditolak.
        $payload['file'] = $this->buatPdf('lain.pdf');
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'arsip-digital'), $payload)
            ->assertSessionHasErrors('nomor_arsip');
        $this->assertSame(1, \App\Models\ArsipDigital::count());

        // Tanpa berkas ditolak.
        $payload['nomor_arsip'] = 'ARS/2026/002';
        unset($payload['file']);
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'arsip-digital'), $payload)
            ->assertSessionHasErrors('file');
        $this->assertSame(1, \App\Models\ArsipDigital::count());
    }

    public function test_arsip_otomatis_hanya_untuk_naskah_legal_dan_idempoten(): void
    {
        // Surat masuk belum selesai -> belum diarsipkan.
        $suratMasuk = SuratMasuk::create([
            'nomor_surat' => 'SM/AUDIT/001',
            'nomor_agenda' => 'AG-AUDIT-1',
            'tanggal_surat' => now(),
            'tanggal_diterima' => now(),
            'pengirim' => 'Instansi',
            'perihal' => 'Uji Arsip',
            'sifat' => 'Biasa',
            'status' => 'Diterima',
            'status_surat_id' => \App\Models\StatusSurat::where('nama', 'Review')->value('id'),
            'keamanan' => 'R',
        ]);
        $this->assertNull(ArsipService::arsipkanSuratMasuk($suratMasuk));

        $suratMasuk->forceFill(['status' => 'Selesai'])->saveQuietly();
        $arsip1 = ArsipService::arsipkanSuratMasuk($suratMasuk);
        $this->assertNotNull($arsip1);
        $this->assertSame('Rahasia', $arsip1->sifat_arsip);
        $this->assertSame($arsip1->id, ArsipService::arsipkanSuratMasuk($suratMasuk)->id);

        // Surat keluar tanpa TTE -> tidak diarsipkan meski status Selesai.
        $suratKeluar = SuratKeluar::create([
            'nomor_surat' => 'SK/AUDIT/001',
            'tanggal_surat' => now(),
            'tujuan' => 'PT Uji',
            'perihal' => 'Uji Arsip Keluar',
            'sifat' => 'Biasa',
            'status' => 'Selesai',
            'keamanan' => 'SR',
            'status_surat_id' => \App\Models\StatusSurat::where('nama', 'Signed')->value('id'),
        ]);
        $this->assertNull(ArsipService::arsipkanSuratKeluar($suratKeluar));

        $suratKeluar->update(['signature_hash' => 'sig-uji', 'signed_at' => now()]);
        $arsip2 = Arsip::where('surat_keluar_id', $suratKeluar->id)->first();
        $this->assertNotNull($arsip2);
        $this->assertSame('Sangat Rahasia', $arsip2->sifat_arsip);
        $this->assertStringStartsWith('SK/', $arsip2->nomor_arsip);
    }

    public function test_alur_penyusutan_arsip_dan_peminjaman_inaktif(): void
    {
        JadwalRetensiArsip::create([
            'klasifikasi_arsip_id' => $this->klasifikasiUji->id,
            'retensi_aktif' => 2,
            'retensi_inaktif' => 3,
            'keterangan_penyusutan' => 'Musnah',
        ]);

        $arsip = Arsip::create([
            'klasifikasi_arsip_id' => $this->klasifikasiUji->id,
            'nomor_arsip' => 'ARS/OLD/001',
            'nama_berkas' => 'Berkas Lama',
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Biasa',
            'tanggal_cipta' => (now()->year - 7).'-06-15',
            'status_arsip' => 'Aktif',
        ]);

        $this->assertSame('Usul Musnah', $arsip->fase_retensi);
        $this->assertTrue(Route::has('panel.app.arsip.usul-musnah'));
        $this->assertTrue(Route::has('panel.app.arsip.pindah-inaktif'));

        // Aktif -> Inaktif dengan lokasi rak/boks.
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.arsip.pindah-inaktif', $arsip->id), ['rak' => 'R-01', 'boks' => 'B-02'])
            ->assertRedirect();
        $arsip->refresh();
        $this->assertSame('Inaktif', $arsip->status_arsip);
        $this->assertSame('R-01', $arsip->rak);
        $this->assertSame('B-02', $arsip->boks);
        $this->assertNotNull($arsip->dipindahkan_pada);

        // Peminjaman hanya untuk arsip inaktif, dan tidak bisa ganda.
        $this->actingAs($this->staffA)
            ->post(route('panel.app.arsip.pinjam', $arsip->id), [
                'keperluan' => 'Audit internal',
                'tanggal_pinjam' => now()->toDateString(),
                'rencana_kembali' => now()->addDays(3)->toDateString(),
            ])->assertRedirect();
        $pinjam = $arsip->peminjamans()->firstOrFail();
        $this->assertSame('Dipinjam', $pinjam->status);
        $this->actingAs($this->staffA)
            ->post(route('panel.app.arsip.pinjam', $arsip->id), [
                'keperluan' => 'Pinjam lagi',
                'tanggal_pinjam' => now()->toDateString(),
            ])->assertSessionHasErrors('arsip');

        $this->actingAs($this->staffA)
            ->post(route('panel.app.arsip.kembalikan', $pinjam->id), ['catatan' => 'Kembali lengkap'])
            ->assertRedirect();
        $this->assertSame('Dikembalikan', $pinjam->fresh()->status);
        $this->assertNotNull($pinjam->fresh()->tanggal_kembali);

        // Usul musnah -> musnah dengan berita acara.
        $this->actingAs($this->sekretaris)->post(route('panel.app.arsip.usul-musnah', $arsip->id))->assertRedirect();
        $this->assertSame('Usul Musnah', $arsip->fresh()->status_arsip);
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.arsip.musnahkan', $arsip->id), [
                'berita_acara_nomor' => 'BA/2026/001',
                'berita_acara_tanggal' => now()->toDateString(),
                'berita_acara_catatan' => 'Dimusnahkan sesuai JRA.',
            ])->assertRedirect();
        $arsip->refresh();
        $this->assertSame('Musnah', $arsip->status_arsip);
        $this->assertSame('BA/2026/001', $arsip->berita_acara_nomor);
        $this->assertNotNull($arsip->musnah_pada);
    }

    public function test_arsip_ikut_aturan_visibilitas_naskah_sumber(): void
    {
        $surat = SuratMasuk::create([
            'nomor_surat' => 'SM/AKSES/001',
            'nomor_agenda' => 'AG-AKSES-1',
            'tanggal_surat' => now(),
            'tanggal_diterima' => now(),
            'pengirim' => 'Instansi',
            'perihal' => 'Akses Arsip',
            'sifat' => 'Biasa',
            'status' => 'Diterima',
            'status_surat_id' => \App\Models\StatusSurat::where('nama', 'Review')->value('id'),
        ]);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))->assertOk();
    }

    public function test_menu_dan_peran_dibersihkan_sesuai_pemisahan_tugas(): void
    {
        $this->assertSame('Pengaturan', config('panel.panels.admin.resources.kode-masalah.group'));
        $this->assertSame('Pengaturan', config('panel.panels.admin.resources.tingkat-keamanan.group'));
        $this->assertSame('Pengaturan', config('panel.panels.admin.resources.kecepatan-naskah.group'));
        $this->assertSame('Pengaturan', config('panel.panels.admin.resources.jenis-naskah.group'));

        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Review Surat')
            ->assertDontSee('>Tembusan<', false)
            ->assertDontSee('Master Tata Naskah')
            ->assertSee('Pengaturan');

        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.resource.index', 'review-surat'))->assertNotFound();
        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.resource.index', 'tembusan'))->assertNotFound();
        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.manual-book'))->assertOk();

        // SRIKANDI: registrasi naskah masuk hanya TU/Sekretaris/Admin.
        $this->assertTrue($this->sekretaris->can('create_surat::masuk'));
        $this->assertFalse($this->staffA->can('create_surat::masuk'));
        $this->assertTrue($this->staffA->can('view_any_surat::masuk'));
        $this->assertTrue($this->staffA->can('create_surat::keluar'));
        $this->assertTrue($this->staffA->can('create_nota::dinas'));
    }

    public function test_share_agenda_publik_memakai_signed_url(): void
    {
        $agenda = Splaner::create([
            'title' => 'Rapat Koordinasi Publik',
            'description' => 'Koordinasi lintas unit.',
            'start_time' => now()->addDay()->setTime(9, 0),
            'end_time' => now()->addDay()->setTime(11, 0),
            'location' => 'Ruang Rapat',
            'user_id' => $this->direktur->id,
            'created_by' => $this->direktur->id,
            'status' => 'Dijadwalkan',
        ]);

        $signed = URL::signedRoute('agenda.publik', ['splaner' => $agenda->id]);

        $this->get($signed)->assertOk()->assertSee('Rapat Koordinasi Publik');
        $this->get($signed.'rusak')->assertForbidden();
        $this->get(url('/agenda/'.$agenda->id))->assertForbidden();
    }

    public function test_tembusan_tertaut_akun_memberi_akses_dan_notifikasi(): void
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), [
                'nomor_surat' => 'SM/TEMBUSAN/001',
                'tanggal_surat' => '2026-12-20',
                'pengirim' => 'Instansi',
                'perihal' => 'Surat Dengan Tembusan',
                'sifat' => 'Biasa',
                'tujuan_user_id' => $this->direktur->id,
                'tembusan' => $this->staffA->name,
            ])->assertRedirect();

        $surat = SuratMasuk::where('nomor_surat', 'SM/TEMBUSAN/001')->firstOrFail();
        $this->assertSame($this->staffA->name, $surat->tembusan);

        // Tembusan tertaut ke akun: pengguna mendapat akses dan notifikasi.
        $this->assertTrue($surat->tembusanUsers()->where('users.id', $this->staffA->id)->exists());
        Notification::assertSentTo($this->staffA, \App\Notifications\CarikNotification::class,
            fn ($n) => $n->title === 'Tembusan Naskah');
        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['surat-masuk', $surat->id]))
            ->assertOk();
    }
}
