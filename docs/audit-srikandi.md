# Audit Standar Kearsipan & SRIKANDI

Tanggal audit: 2026-12-30

## 1. Acuan yang dipelajari

SRIKANDI (Sistem Informasi Kearsipan Dinamis Terintegrasi) adalah aplikasi umum
kearsipan dinamis nasional. Rujukan utama:

- UU No. 43 Tahun 2009 tentang Kearsipan; PP No. 28 Tahun 2012.
- Perpres No. 95 Tahun 2018 (SPBE).
- KepmenPANRB No. 679 Tahun 2020 — Aplikasi Umum Bidang Kearsipan Dinamis.
- PerANRI No. 4 Tahun 2021 — Pedoman Penerapan SRIKANDI.
- PerANRI No. 5 Tahun 2021 — Pedoman Umum Tata Naskah Dinas.
- Perka ANRI No. 13 Tahun 2014 — pola retensi arsip (2/5/10 tahun/permanen).

Lima NSPK wajib: (1) Tata Naskah Dinas, (2) Klasifikasi Arsip, (3) Jadwal
Retensi Arsip (JRA), (4) Klasifikasi Keamanan dan Akses Arsip Dinamis (SKKAD),
(5) Pedoman Pengelolaan Arsip Dinamis.

### Alur baku SRIKANDI yang dijadikan pembanding

1. **Naskah masuk** — registrasi hanya oleh TU/Sekretaris/Agendaris (buku
   agenda, identitas pengirim, jenis/sifat/urgensi, nomor & tanggal, perihal,
   isi ringkas, PDF, tujuan, tembusan) → disposisi berjenjang (tindak lanjut,
   koordinasi, arahan, selesai) → log disposisi.
2. **Naskah keluar** — konsep → verifikasi → penandatanganan TTE → kirim →
   arsip; penomoran otomatis; template/borang naskah dinas.
3. **Nota dinas** — konsep → verifikasi/persetujuan → legalisasi → arsip.
4. **Kearsipan** — klasifikasi & JRA menentukan fase Aktif/Inaktif/Usul
   Musnah/Permanen; metadata lengkap (pencipta, tanggal, klasifikasi, sifat,
   tingkat perkembangan, status, lokasi, berkas, checksum); akses mengikuti
   SKKAD; pemindahan/pemusnahan/permanen dengan berita acara.

## 2. Kesesuaian implementasi saat ini

### Sudah sesuai (dengan perbaikan pada audit ini)

- Registrasi naskah masuk: nomor agenda otomatis, tanggal diterima, klasifikasi
  (kode fungsi, keamanan, kecepatan + tenggat), lampiran PDF terenkripsi +
  hash, notifikasi ke TU/admin dan tujuan. **Perbaikan:** izin
  `create_surat::masuk` kini hanya untuk TU/Sekretaris/Admin (bukan staff).
- Disposisi berjenjang berbasis pohon unit, re-disposisi (status sebelumnya
  `Diteruskan`, `step` bertambah), konfirmasi baca, penyelesaian, propagasi
  status akhir seluruh rantai, log disposisi. Tembusan tersimpan pada surat
  masuk/disposisi/surat keluar.
- Surat keluar: template resmi 8 jenis (Undangan, Pemberitahuan, Permohonan,
  Penawaran, Tagihan, Teguran, Kuasa, Perjanjian Kerja Sama), upload DOCX,
  form variabel pengganti, TTE RSA-SHA256 + QR verifikasi publik, pengembalian
  ke Revisi/Draft, guard TTE hanya pada tahap Review, registrasi menjadi Surat
  Masuk internal dengan satu sumber lampiran.
- Nota dinas: jenis (7 jenis), alur Draft → Diajukan → Disetujui/Ditolak,
  catatan verifikator, ApprovalHistory, visibilitas pembuat/tujuan, unduhan
  aman, **otomatis diarsipkan saat Disetujui**.
- Kearsipan: arsip otomatis hanya untuk naskah legal (Surat Keluar bertanda
  tangan TTE; Surat Masuk/Nota Dinas berstatus final), idempoten, metadata
  standar (klasifikasi, nomor arsip unik, tingkat perkembangan, sifat arsip
  dari tingkat keamanan, tanggal cipta, status, lokasi, referensi berkas sama),
  visibilitas mengikuti naskah sumber, unduhan lewat `FileAccessService`.
- Arsip Digital: form standar (nomor arsip unik, judul, kategori, klasifikasi,
  deskripsi, tanggal, tingkat perkembangan, sifat, status, lokasi, berkas),
  metadata file & `uploaded_by`, akses hanya pengunggah/admin.
- Keamanan: enkripsi file + hash SHA-256, isolasi visibilitas per unit,
  signed URL agenda publik, rate limit, tidak ada akses langsung lintas unit.

### Kesenjangan audit yang SELESAI diperbaiki (2026-12-30)

1. **SKKAD sudah ditegakkan.** Kolom `keamanan` dan `sifat_arsip` tersimpan,
   tetapi tidak membatasi siapa yang boleh melihat/mengunduh (akses hanya
   `DocumentVisibility::clearanceLevel()` + `applyClearance()`: staff/kasubbag
   (level TK) tidak dapat membuka naskah R/SR; kabag/sekretaris (R) tidak dapat
   membuka SR; admin/direktur membuka semua. Berlaku untuk daftar, detail,
   unduhan berkas (`FileAccessService`), dan ekspor CSV.
2. **Penyusutan arsip sudah menjadi alur.** Status Aktif → Inaktif (rak/boks/
   lokasi, `dipindahkan_pada`) → Usul Musnah → Musnah (nomor/tanggal/catatan
   berita acara, `musnah_pada`) atau penyerahan arsip permanen (berita acara,
   `diserahkan_pada`). Aksi hanya oleh pemegang `update_arsip` dan validasi
   nasib akhir JRA.
3. **Peminjaman arsip inaktif sudah ada** (`arsip_peminjamans`): hanya untuk
   arsip Inaktif, menolak peminjaman ganda, mencatat keperluan/tanggal/rencana
   kembali, dan pengembalian oleh peminjam/pengelola. Pemberkasan rak/boks
   tersedia pada arsip.
4. **Tembusan sudah tertaut ke akun pengguna** (`document_tembusans`
   polymorphic): nama pada kolom tembusan dicocokkan ke name/username/email,
   pengguna mendapat notifikasi "Tembusan Naskah", hak baca (daftar/detail/
   unduhan), dan notifikasi saat nota dinas disetujui. Berlaku untuk Surat
   Masuk, Surat Keluar, Disposisi, dan Nota Dinas.
5. **Verifikator & pengiriman surat keluar terpisah.** Kolom `verifikator_id`,
   `verified_by_id`, `verified_at`, `catatan_verifikasi`; aksi Verifikasi
   (`approval.verify`) sebelum TTE (TTE ditolak bila belum diverifikasi); aksi
   Kirim (`approval.kirim`) mencatat `sent_at`, `sent_to`, `delivery_method`
   (Surat/Email/Kurir/Faksimili/Sistem Internal) dan status Terkirim.
6. **Form publik masuk antrean verifikasi.** Status awal `Menunggu
   Verifikasi`; TU/Sekretaris memverifikasi lewat aksi Registrasi Surat Masuk
   (`surat-masuk.registrasi`) yang menetapkan nomor agenda resmi, tujuan,
   tahap Review, status Diterima, dan notifikasi penerima.
7. **Mail-merge DOCX berjalan.** `DocxTemplateService` mengganti placeholder
   `[key]` pada word/document.xml, header, dan footer DOCX template resmi
   dengan nilai form/template_fields; hasil disimpan terenkripsi di
   `dokumen_template_path` dan dapat diunduh sebagai `.docx`.
8. **Nota Dinas memiliki TTE/QR dan tembusan.** Saat disetujui, verifikator
   menandatangani payload nota (RSA-SHA256), `qr_code`, `signature_hash`,
   `signed_at`, `actual_signer_id` tersimpan; verifikasi publik lewat
   `/validasi-nota/{code}`; tembusan menerima notifikasi.
9. **Arsip otomatis menyimpan checksum SHA-256 sendiri** (dari isi berkas
   terdekripsi atau metadata naskah), dan tersedia Ekspor Paket Arsip ZIP
   (`arsip.ekspor-paket`) berisi `manifest.json` (metadata, JRA, penyusutan,
   peminjaman, verifikasi checksum) + berkas asli terdekripsi.

## 3. Perbaikan yang dilakukan selama audit

- Izin registrasi Surat Masuk dibatasi untuk TU/Sekretaris/Admin.
- Peran kepala sub/bagian/cabang & direktur mendapat izin lihat Arsip (akses
  per-record tetap dibatasi `ArsipPolicy` + `DocumentVisibility`).
- Validasi unggahan DOCX template diperbaiki (sebelumnya selalu ditolak karena
  dianggap bukan PDF).
- Alur Nota Dinas (ajukan/setujui/tolak), visibilitas pembuat/tujuan, unduhan
  file, dan pengarsipan otomatis saat disetujui ditambahkan.
- Guard TTE: hanya dapat ditandatangani pada tahap Review dan setelah
  verifikasi bila verifikator ditunjuk.
- Penegakan SKKAD, alur penyusutan/peminjaman arsip, tembusan tertaut akun,
  antrean registrasi surat masuk publik, verifikasi/kirim surat keluar,
  mail-merge DOCX, TTE/QR Nota Dinas, checksum & paket ekspor arsip.

## 4. Cakupan test audit

- `tests/Feature/PerusahaanAlurLengkapTest.php` — skenario perusahaan:
  eksternal (form publik), sekretaris/TU, direksi, kepala bagian (re-disposisi
  lintas bagian), kepala sub bagian, staff, template resmi + TTE + QR + arsip,
  revisi, nota dinas sampai arsip.
- `tests/Feature/AuditStandarKearsipanTest.php` — file DOCX template resmi,
  standar Arsip Digital, syarat legal arsip otomatis & idempotensi, alur
  penyusutan & peminjaman arsip, visibilitas arsip, pemisahan menu/peran,
  signed share agenda, tembusan tertaut akun.
- `tests/Feature/SrikandiComplianceTest.php` — penegakan SKKAD, tembusan Nota
  Dinas + TTE/QR publik, mail-merge DOCX template resmi, penyerahan arsip
  permanen, checksum & ekspor paket arsip ZIP.
- Test alur sebelumnya tetap dipertahankan (surat masuk/keluar/disposisi,
  keamanan file, QR, retensi ANRI, dll).
