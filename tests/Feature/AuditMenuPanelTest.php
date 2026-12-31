<?php

namespace Tests\Feature;

use App\Livewire\LandingPage;
use App\Models\BukuTamu;
use App\Models\Notulensi;
use App\Models\Splaner;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\HtmlAman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsOfficeOrg;
use Tests\TestCase;

/**
 * Audit keamanan & performa seluruh menu/panel (2026-12-30).
 */
class AuditMenuPanelTest extends TestCase
{
    use BuildsOfficeOrg;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpOffice();
    }

    private function superAdmin(): User
    {
        return $this->buatAkun('Super Admin Uji', 'uji.super', 'super_admin');
    }

    public function test_semua_menu_panel_terbuka_tanpa_error_500(): void
    {
        $admin = $this->sekretaris; // peran admin: akses panel app + admin
        $super = $this->superAdmin();

        foreach (['app', 'admin'] as $panel) {
            foreach (array_keys(config("panel.panels.{$panel}.resources")) as $slug) {
                $res = $this->actingAs($admin)->get(route("panel.{$panel}.resource.index", $slug));
                $this->assertContains($res->status(), [200, 302, 403], "{$panel}/{$slug} returned {$res->status()}");
                $this->assertNotSame(500, $res->status());
            }

            foreach (['dashboard', 'kalender', 'acc-saya', 'notifikasi'] as $page) {
                $route = $page === 'dashboard'
                    ? "panel.{$panel}.dashboard"
                    : "panel.{$panel}.{$page}";
                $this->actingAs($admin)->get(route($route))->assertOk();
            }
        }

        // Halaman khusus admin.
        foreach (['settings.edit', 'manual-book', 'buku-tamu.impor', 'sistem.backup', 'sistem.optimalisasi', 'sistem.api'] as $name) {
            $this->actingAs($admin)->get(route('panel.admin.'.$name))->assertOk();
        }

        // Halaman khusus super admin.
        foreach (array_keys(config('panel.panels.superadmin.resources')) as $slug) {
            $res = $this->actingAs($super)->get(route('panel.superadmin.resource.index', $slug));
            $this->assertContains($res->status(), [200, 403]);
            $this->assertNotSame(500, $res->status());
        }
        foreach (['panel.superadmin.peran.index', 'panel.superadmin.exception', 'panel.superadmin.dashboard', 'panel.superadmin.kalender'] as $name) {
            $this->actingAs($super)->get(route($name))->assertOk();
        }

        // Staff: halaman yang tidak diizinkan harus 403, bukan 500.
        foreach (array_keys(config('panel.panels.app.resources')) as $slug) {
            $res = $this->actingAs($this->staffA)->get(route('panel.app.resource.index', $slug));
            $this->assertContains($res->status(), [200, 302, 403], "staff app/{$slug} returned {$res->status()}");
        }
    }

    public function test_cetak_surat_keluar_terlindungi_visibilitas(): void
    {
        $this->actingAs($this->staffA)
            ->post(route('panel.app.resource.store', 'surat-keluar'), [
                'nomor_surat' => 'SK/PRINT/001',
                'tanggal_surat' => '2026-12-20',
                'tujuan' => 'PT Contoh',
                'perihal' => 'Surat Uji Cetak',
                'sifat' => 'Biasa',
                'is_internal' => '0',
                'penandatangan_id' => $this->direktur->id,
                'isi_surat' => 'Isi uji cetak.',
            ])->assertRedirect();

        $surat = SuratKeluar::where('nomor_surat', 'SK/PRINT/001')->firstOrFail();

        $this->actingAs($this->staffB)
            ->get(route('surat-keluar.print', $surat->id))
            ->assertForbidden();
        $this->actingAs($this->staffA)
            ->get(route('surat-keluar.print', $surat->id))
            ->assertOk();
    }

    public function test_agenda_pribadi_tidak_bisa_diakses_pengguna_lain(): void
    {
        $agenda = Splaner::create([
            'title' => 'Agenda Rahasia Direktur',
            'start_time' => now()->addDay()->setTime(9, 0),
            'end_time' => now()->addDay()->setTime(10, 0),
            'user_id' => $this->direktur->id,
            'created_by' => $this->direktur->id,
            'status' => 'Dijadwalkan',
        ]);

        $this->actingAs($this->staffA)
            ->get(route('panel.app.resource.show', ['splaner', $agenda->id]))
            ->assertForbidden();
        $this->actingAs($this->direktur)
            ->get(route('panel.app.resource.show', ['splaner', $agenda->id]))
            ->assertOk();
    }

    public function test_data_kehadiran_notulensi_terlindungi(): void
    {
        $notulensi = Notulensi::create([
            'tanggal' => now()->toDateString(),
            'tempat' => 'Aula',
            'agenda' => 'Rapat Internal',
            'pimpinan_rapat' => $this->direktur->name,
            'notulis_id' => $this->staffA->id,
            'peserta' => [],
            'isi_notulensi' => 'Isi rapat.',
            'status' => 'Draft',
        ]);

        $this->actingAs($this->staffB)
            ->getJson(route('panel.app.notulensi.hadir.data', $notulensi->id))
            ->assertForbidden();
        $this->actingAs($this->staffA)
            ->getJson(route('panel.app.notulensi.hadir.data', $notulensi->id))
            ->assertForbidden();
        $this->actingAs($this->sekretaris)
            ->getJson(route('panel.app.notulensi.hadir.data', $notulensi->id))
            ->assertOk();
    }

    public function test_verifikasi_qr_publik_tidak_menyatakan_sah_dokumen_tanpa_ttd(): void
    {
        $surat = SuratKeluar::create([
            'nomor_surat' => 'SK/PALSU/001',
            'tanggal_surat' => now()->toDateString(),
            'tujuan' => 'Umum',
            'perihal' => 'Dokumen Belum Ditandatangani',
            'sifat' => 'Biasa',
            'keamanan' => 'B',
            'status' => 'Draft',
            'qr_code' => 'qr-palsu-001',
            'penandatangan_id' => $this->direktur->id,
            'created_by' => $this->direktur->id,
        ]);

        Livewire::test(LandingPage::class)
            ->set('verificationCode', $surat->qr_code)
            ->call('verifyDocument')
            ->assertSet('verificationValid', false)
            ->assertSee('Dokumen Tidak Valid');
    }

    public function test_pencarian_publik_tidak_membocorkan_naskah_rahasia_dan_wildcard(): void
    {
        $rahasia = SuratMasuk::create([
            'nomor_surat' => 'RAH/2026/001',
            'nomor_agenda' => 'AG-RAH-001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_diterima' => now()->toDateString(),
            'pengirim' => 'Instansi',
            'perihal' => 'Rahasia Negara',
            'sifat' => 'Biasa',
            'keamanan' => 'R',
            'status' => 'Diterima',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
        ]);

        $terbuka = SuratMasuk::create([
            'nomor_surat' => 'PUB/2026/002',
            'nomor_agenda' => 'AG-PUB-002',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_diterima' => now()->toDateString(),
            'pengirim' => 'Instansi',
            'perihal' => 'Informasi Publik',
            'sifat' => 'Biasa',
            'keamanan' => 'B',
            'status' => 'Diterima',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
        ]);

        Livewire::test(LandingPage::class)
            ->set('search', 'RAH/2026')
            ->call('performSearch')
            ->assertSet('resultMasuk', null)
            ->set('search', 'PUB/2026')
            ->call('performSearch')
            ->assertSet('resultMasuk.id', $terbuka->id)
            ->set('search', '%')
            ->call('performSearch')
            ->assertSet('resultMasuk', null);
    }

    public function test_buku_tamu_aksi_admin_saja(): void
    {
        $tamu = BukuTamu::create([
            'nama_lengkap' => 'Tamu Uji',
            'instansi_asal' => 'PT Uji',
            'nama_tujuan' => $this->direktur->name,
            'tujuan_user_id' => $this->direktur->id,
            'keperluan' => 'Kunjungan',
            'waktu_kunjungan' => now(),
            'status' => 'Menunggu',
        ]);

        $this->actingAs($this->staffA)->get(route('panel.admin.buku-tamu.template'))->assertForbidden();
        $this->actingAs($this->staffA)
            ->post(route('panel.admin.buku-tamu.bulk'), ['ids' => [$tamu->id], 'status' => 'Selesai'])
            ->assertForbidden();
        $this->assertSame('Menunggu', $tamu->fresh()->status);

        $this->actingAs($this->sekretaris)->get(route('panel.admin.buku-tamu.template'))->assertOk();
        $this->actingAs($this->sekretaris)
            ->post(route('panel.admin.buku-tamu.bulk'), ['ids' => [$tamu->id], 'status' => 'Selesai'])
            ->assertRedirect();
        $this->assertSame('Selesai', $tamu->fresh()->status);
    }

    public function test_html_aman_membuang_skrip_dan_event_handler(): void
    {
        $kotor = '<p onclick="alert(1)">Halo <strong>Dunia</strong></p><script>alert(2)</script><a href="javascript:alert(3)">tautan</a><img src="x" onerror="alert(4)">';
        $bersih = HtmlAman::bersihkan($kotor);

        $this->assertStringContainsString('<strong>Dunia</strong>', $bersih);
        $this->assertStringNotContainsString('<script', $bersih);
        $this->assertStringNotContainsString('onclick', $bersih);
        $this->assertStringNotContainsString('javascript:', $bersih);
        $this->assertStringNotContainsString('onerror', $bersih);
    }

    public function test_warna_primer_pengaturan_harus_hex_valid(): void
    {
        $this->actingAs($this->sekretaris)
            ->put(route('panel.admin.settings.update'), [
                'company_name' => 'Perusahaan Uji',
                'primary_color' => 'red; background:url(javascript:alert(1))',
            ])->assertSessionHasErrors('primary_color');

        $this->actingAs($this->sekretaris)
            ->put(route('panel.admin.settings.update'), [
                'company_name' => 'Perusahaan Uji',
                'primary_color' => '#1E40AF',
            ])->assertSessionHasNoErrors();
    }

    public function test_semua_halaman_publik_memakai_font_plus_jakarta_sans(): void
    {
        $this->get('/')->assertOk()->assertSee('Plus+Jakarta+Sans', false);
        $this->get(route('login'))->assertOk()->assertSee('Plus+Jakarta+Sans', false);
        $this->get(route('public.surat-masuk'))->assertOk()->assertSee('Plus+Jakarta+Sans', false);
        $this->get(route('public.buku-tamu'))->assertOk()->assertSee('Plus+Jakarta+Sans', false);
        $this->get('/')->assertDontSee('fonts.bunny.net', false);
    }

    public function test_shell_panel_memakai_design_system_dan_navigasi_mobile_modern(): void
    {
        $res = $this->actingAs($this->sekretaris)->get(route('panel.app.dashboard'));
        $res->assertOk()
            ->assertSee('ui-page', false)
            ->assertSee('ui-card', false)
            ->assertSee('Navigasi utama')
            ->assertSee('Tambah agenda')
            ->assertSee('Plus+Jakarta+Sans', false);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->assertSee('ui-table-wrap', false)
            ->assertSee('Filter')
            ->assertSee('Tambah surat masuk');
    }

    public function test_sidebar_bisa_diciutkan_dan_grup_menu_bisa_dilipat(): void
    {
        $html = $this->actingAs($this->sekretaris)->get(route('panel.app.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('id="rb-sidebar-toggle"', $html);
        $this->assertStringContainsString('rbToggleSidebar()', $html);
        $this->assertStringContainsString('rb-sidebar-mini', $html);
        $this->assertStringContainsString('<details class="rb-group', $html);
        $this->assertStringContainsString('rb-group-summary', $html);
        $this->assertStringContainsString('data-group="app:Persuratan"', $html);
        $this->assertStringContainsString('rb-sidebar-info', $html);
        $this->assertStringContainsString('aria-label="Surat Masuk"', $html);

        // Semua ikon menu unik (tidak ada path SVG yang dipakai dua menu).
        $r = new \ReflectionClass(\App\Support\PanelMenu::class);
        $ikon = $r->getConstant('IKON');
        $this->assertSame(count($ikon), count(array_unique($ikon)), 'Ada ikon menu yang duplikat');
        foreach (array_keys(config('panel.panels.app.resources')) as $slug) {
            $this->assertArrayHasKey($slug, $ikon, "Ikon menu {$slug} belum ada");
        }
    }

    public function test_form_agenda_lengkap_menyimpan_detail_dan_waktu(): void
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'splaner'), [
                'title' => 'Rapat Evaluasi Triwulan',
                'kategori' => 'Rapat',
                'start_time' => '2026-12-31T09:00',
                'end_time' => '2026-12-31T11:30',
                'location' => 'Ruang Rapat Utama',
                'status' => 'Dijadwalkan',
                'prioritas' => 'Tinggi',
                'user_id' => $this->direktur->id,
                'description' => 'Evaluasi program kerja triwulan IV.',
                'file' => $this->buatPdf('undangan-rapat.pdf'),
            ])->assertSessionHasNoErrors()->assertRedirect();

        $agenda = Splaner::where('title', 'Rapat Evaluasi Triwulan')->firstOrFail();
        $this->assertSame('Rapat', $agenda->kategori);
        $this->assertSame('Tinggi', $agenda->prioritas);
        $this->assertSame('Dijadwalkan', $agenda->status);
        $this->assertSame($this->direktur->id, $agenda->user_id);
        $this->assertSame('09:00', $agenda->start_time->format('H:i'));
        $this->assertSame('11:30', $agenda->end_time->format('H:i'));
        $this->assertNotNull($agenda->file_path);
        $this->assertSame('undangan-rapat.pdf', $agenda->original_name);

        // Form edit memuat seluruh field detail agenda.
        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.edit', ['splaner', $agenda->id]))
            ->assertOk()
            ->assertSee('Kategori Agenda')
            ->assertSee('Prioritas')
            ->assertSee('Waktu Selesai')
            ->assertSee('Pemilik / Penanggung Jawab')
            ->assertSee('Terkait Surat Masuk')
            ->assertSee('type="datetime-local"', false);
    }

    public function test_tambah_delegasi_plh_dari_menu_pengaturan(): void
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.admin.resource.store', 'user-delegation'), [
                'user_id' => $this->direktur->id,
                'delegate_user_id' => $this->kabagA->id,
                'start_date' => '2026-12-30',
                'end_date' => '2027-01-05',
                'is_active' => '1',
                'notes' => 'Plh saat cuti.',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('user_delegations', [
            'user_id' => $this->direktur->id,
            'delegate_user_id' => $this->kabagA->id,
            'is_active' => 1,
        ]);
        $this->assertTrue(\App\Services\DelegationService::checkDelegation($this->direktur->id, $this->kabagA->id));
    }

    public function test_preview_berkas_docx_menampilkan_halaman_html(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Isi Surat Uji DOCX</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $docxBytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        $path = \App\Services\FileEncryptionService::encryptAndStore(
            \Illuminate\Http\UploadedFile::fake()->createWithContent('surat.docx', $docxBytes),
            'uji'
        );
        $template = \App\Models\TemplateSurat::create([
            'name' => 'Template Uji Preview',
            'kategori' => 'undangan',
            'file_path' => $path,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'original_name' => 'surat.docx',
        ]);

        $this->actingAs($this->sekretaris)
            ->get(route('file.preview', ['path' => $template->file_path]))
            ->assertOk()
            ->assertSee('Pratinjau HTML dari dokumen DOCX')
            ->assertSee('Isi Surat Uji DOCX')
            ->assertSee('Unduh berkas');
    }

    public function test_widget_dan_filter_notulensi_arsip_digital_buku_tamu(): void
    {
        // Notulensi: widget + filter status.
        Notulensi::create([
            'tanggal' => now()->toDateString(),
            'tempat' => 'Aula',
            'agenda' => 'Rapat Draft Uji',
            'pimpinan_rapat' => $this->direktur->name,
            'notulis_id' => $this->staffA->id,
            'peserta' => [],
            'isi_notulensi' => 'Isi',
            'status' => 'Draft',
        ]);
        Notulensi::create([
            'tanggal' => now()->toDateString(),
            'tempat' => 'Aula',
            'agenda' => 'Rapat Disetujui Uji',
            'pimpinan_rapat' => $this->direktur->name,
            'notulis_id' => $this->staffA->id,
            'peserta' => [],
            'isi_notulensi' => 'Isi',
            'status' => 'Approved',
        ]);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', 'notulensi'))
            ->assertOk()
            ->assertSee('Notulensi Bulan Ini')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Disetujui / Diteruskan')
            ->assertSee('rb-fab', false);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', ['notulensi', 'status' => 'Draft']))
            ->assertOk()
            ->assertSee('Rapat Draft Uji')
            ->assertDontSee('Rapat Disetujui Uji')
            ->assertSee('Filter aktif');

        // Arsip Digital: widget + filter kategori/sifat/status + klasifikasi.
        $path = \App\Services\FileEncryptionService::encryptAndStore($this->buatPdf('arsip.pdf'), 'uji');
        \App\Models\ArsipDigital::create([
            'nomor_arsip' => 'AD/001', 'judul' => 'Laporan Keuangan Uji', 'kategori' => 'Laporan',
            'klasifikasi_arsip_id' => $this->klasifikasiUji->id, 'tanggal_arsip' => now()->toDateString(),
            'tingkat_perkembangan' => 'Asli', 'sifat_arsip' => 'Terbatas', 'status_arsip' => 'Aktif',
            'file_path' => $path, 'uploaded_by' => $this->sekretaris->id,
        ]);
        \App\Models\ArsipDigital::create([
            'nomor_arsip' => 'AD/002', 'judul' => 'Dokumentasi Uji', 'kategori' => 'Dokumentasi',
            'klasifikasi_arsip_id' => $this->klasifikasiUji->id, 'tanggal_arsip' => now()->toDateString(),
            'tingkat_perkembangan' => 'Asli', 'sifat_arsip' => 'Biasa', 'status_arsip' => 'Inaktif',
            'file_path' => $path, 'uploaded_by' => $this->sekretaris->id,
        ]);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', 'arsip-digital'))
            ->assertOk()
            ->assertSee('Total Arsip Digital')
            ->assertSee('Ditambahkan Bulan Ini')
            ->assertSee('Status Aktif');

        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.resource.index', ['arsip-digital', 'kategori' => 'Laporan', 'sifat_arsip' => 'Terbatas', 'status' => 'Aktif', 'klasifikasi_arsip_id' => $this->klasifikasiUji->id]))
            ->assertOk()
            ->assertSee('Laporan Keuangan Uji')
            ->assertDontSee('Dokumentasi Uji')
            ->assertSee('Kategori: Laporan');

        // Buku Tamu: widget + filter status.
        BukuTamu::create([
            'nama_lengkap' => 'Tamu Menunggu Uji', 'instansi_asal' => 'PT A', 'nama_tujuan' => $this->direktur->name,
            'tujuan_user_id' => $this->direktur->id, 'keperluan' => 'Rapat', 'waktu_kunjungan' => now(), 'status' => 'Menunggu',
        ]);
        BukuTamu::create([
            'nama_lengkap' => 'Tamu Selesai Uji', 'instansi_asal' => 'PT B', 'nama_tujuan' => $this->direktur->name,
            'tujuan_user_id' => $this->direktur->id, 'keperluan' => 'Rapat', 'waktu_kunjungan' => now(), 'status' => 'Selesai',
        ]);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.resource.index', 'buku-tamu'))
            ->assertOk()
            ->assertSee('Tamu Hari Ini')
            ->assertSee('Menunggu')
            ->assertSee('Selesai')
            ->assertSee('rb-fab', false);

        $this->actingAs($this->sekretaris)
            ->get(route('panel.admin.resource.index', ['buku-tamu', 'status' => 'Menunggu']))
            ->assertOk()
            ->assertSee('Tamu Menunggu Uji')
            ->assertDontSee('Tamu Selesai Uji');

        // Tombol tambah desktop disembunyikan di mobile dan tersedia FAB.
        $this->actingAs($this->sekretaris)
            ->get(route('panel.app.kalender'))
            ->assertOk()
            ->assertSee('rb-desktop-only', false)
            ->assertSee('rb-fab', false);
    }
}
