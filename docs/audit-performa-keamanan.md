# Audit Performa & Keamanan Menu/Panel

Tanggal: 2026-12-30

## Cakupan

- Panel **App** (`/app`): surat masuk, surat keluar, disposisi, nota dinas, arsip,
  arsip digital, notulensi, splaner, buku tamu, kalender, ACC saya, notifikasi,
  profil, panduan.
- Panel **Admin** (`/admin`): seluruh resource persuratan + master tata naskah,
  template surat, delegasi, manual book, pengaturan, impor buku tamu, backup,
  sistem, API.
- Panel **Super Admin** (`/superadmin`): pengguna, log aktivitas, izin, peran,
  matriks peran & izin, exception log.
- Halaman publik: landing/tracking, verifikasi QR, input surat masuk, buku tamu,
  daftar hadir & verifikasi notulensi, agenda bertanda tangan (signed URL).

## Temuan keamanan & perbaikan

1. **IDOR cetak surat keluar** — `/surat-keluar/{id}/print` sebelumnya hanya
   `auth`; pengguna login mana pun bisa mencetak isi surat unit lain. Sekarang
   memakai `authorize('view', $record)` (visibilitas + SKKAD).
2. **IDOR agenda pribadi (Splaner)** — `DocumentVisibility::allows()` tidak
   menangani `Splaner` sehingga jatuh ke `default => true`; pengguna dengan izin
   `view_splaner` bisa membuka/mengubah agenda orang lain lewat URL. Ditambahkan
   aturan pemilik/pembuat/peserta/terkait surat yang boleh dilihat.
3. **IDOR data kehadiran notulensi** — `dataHadir` tidak memeriksa otorisasi;
   sekarang `authorize('view', $record)`.
4. **Stored XSS konten kaya** — `{!! !!}` pada Manual Book, isi notulensi PDF,
   kop/badan surat PDF. Ditambahkan `HtmlAman::bersihkan()` (allowlist tag/atribut,
   blok `javascript:`/`data:` berbahaya, buang `on*`, `<script>`, `<iframe>`).
   Dirender di Manual Book dan PDF surat/notulensi.
5. **Verifikasi QR publik palsu** — landing page sebelumnya menampilkan
   "Tanda Tangan Elektronik Sah" hanya karena `qr_code` ditemukan. Sekarang
   memverifikasi RSA-SHA256 terhadap kunci publik penanda tangan + status final,
   dan menampilkan "Dokumen Tidak Valid" bila gagal.
6. **Pencarian publik membocorkan naskah rahasia & wildcard LIKE** — sekarang
   hanya naskah berkeamanan B/Biasa dan sifat bukan Rahasia; `%`/`_` di-escape,
   input dibatasi 100 karakter dan diberi rate limit.
7. **Aksi buku tamu tanpa otorisasi** — `template` dan `bulkStatus` kini hanya
   admin/super admin (sebelumnya pengguna panel mana pun bisa mengubah status).
8. **Policy fatal error** — 8 policy memakai `DocumentVisibility` tanpa `use`
   import sehingga edit/hapus manual book, template surat, delegasi, dsb. berisiko
   fatal error; semua import diperbaiki.
9. **Privilege escalation saat seeding** — `UserSeeder` sebelumnya memberi
   SELURUH izin ke semua peran (staff ikut mendapat izin admin). Sekarang memakai
   matriks `PermissionSeeder::assignToRoles()`.
10. **Validasi berkas & warna** — unggahan publik surat masuk kini dicek magic
    bytes (`BerkasAman`); dokumentasi notulensi disimpan terenkripsi + validasi
    magic bytes; `primary_color` wajib hex valid (cegah injeksi CSS).
11. **Validasi & rate limit** — route daftar hadir/verifikasi notulensi publik
    diberi throttle; API internal diberi throttle; pencarian/verifikasi landing
    diberi batas percobaan.
12. **CSV formula injection** — ekspor CSV mengamankan sel berawalan `= + - @`.
13. **Kebocoran pesan error** — backup gagal tidak lagi menampilkan pesan
    exception mentah ke pengguna; header `Permissions-Policy` ditambahkan.
14. **Undangan ke kalender** — hanya sekretaris/direksi/admin yang boleh
    menjadwalkan surat menjadi agenda.

## Temuan performa & perbaikan

1. **Dashboard**: query statistik, antrean, dan naskah terbaru kini melewati
   `DocumentVisibility` (perbaikan kebocoran hitungan lintas unit) dan antrean
   dibatasi 200 baris; query ganda `jumlahAcc` dihilangkan.
2. **Approval Inbox**: dibatasi 200 baris + scope visibilitas.
3. **Kontrak Sync API**: eager load `statusSurat` (menghilangkan N+1 untuk
   sampai 200 baris).
4. **Ekspor CSV surat keluar**: memakai `cursor()` (streaming per baris) alih-alih
   memuat seluruh tabel ke memori.
5. **Exception Log**: `countByLevel` membaca log per baris (sebelumnya memuat
   seluruh file log ke memori); tampilan log tetap membaca ekor 400 KB.
6. **Indeks database baru** (`2026_12_30_000007_add_audit_performance_indexes`):
   notifikasi unread, agenda (`start_time`, user, surat), surat masuk/keluar
   (`nomor_agenda`, `status_surat_id`, `qr_code`, `verifikator_id`, path dokumen),
   notulensi (`token_hadir`, `qr_code`), nota dinas, arsip, tembusan, peminjaman.
7. **Smoke test seluruh menu** (`AuditMenuPanelTest`): semua resource di panel
   app/admin/superadmin merespons 200/403/302 (tanpa 500), halaman khusus panel
   terbuka normal.

## Rekomendasi lanjutan (belum diubah)

- Tambahkan CSP ketat setelah memindahkan Tailwind CDN & font ke aset lokal
  (saat ini belum dipasang karena inline script/Alpine & CDN membutuhkan
  `unsafe-inline`/`unsafe-eval`).
- Self-host font Plus Jakarta Sans bila aplikasi berjalan di jaringan tertutup.
- Pastikan produksi: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
  `SESSION_ENCRYPT=true`, HTTPS aktif, dan `TRUSTED_PROXIES` diisi sesuai proxy.
- PDF resmi tetap memakai tipografi surat dinas (Times New Roman/sans) agar
  kompatibel dengan DomPDF; seluruh halaman web memakai Plus Jakarta Sans.
