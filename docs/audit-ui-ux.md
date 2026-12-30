# Audit Tampilan, Layout, Button, Form, dan Item

Tanggal: 2026-12-30

## Ruang lingkup
Seluruh halaman panel App, Admin, Super Admin, halaman publik (landing,
verifikasi QR, input surat, buku tamu, agenda publik, notulensi), halaman
login, dan halaman error.

## Temuan utama sebelum perbaikan
1. **Tidak ada sistem komponen** — setiap view menulis ulang kelas Tailwind
   sendiri (`rounded-xl`, `shadow-sm`, `bg-blue-800`, `rounded-lg`, dll.)
   sehingga radius, bayangan, tinggi tombol, dan warna status berbeda-beda.
2. **Mobile belum dirancang** — dock bawah hanya menampilkan karakter `•`
   tanpa ikon, drawer tanpa ikon, header ganda (top bar + judul) memakan ruang,
   tombol kecil di bawah 44px, kartu daftar hanya menampilkan 2 field, tabel
   peran bisa overflow, form publik bergaya desktop dengan bayangan besar.
3. **Konten terasa standar** — daftar hanya tabel/kartu polos, form satu
   kolom panjang tanpa konteks, dashboard hanya 3 kotak angka + daftar, halaman
   detail hanya tumpukan kartu.
4. **Status badge tidak konsisten** — semua status diberi warna hijau,
   termasuk `Ditolak`, `Revisi`, `Draft`, dan `Menunggu`.
5. **Beberapa atribut HTML duplikat** (`class` ganda pada form profil,
   pengaturan, impor buku tamu) dan kelas tombol campur aduk.
6. **Konten error/validasi** memakai gaya lama (rounded-3xl, shadow-2xl,
   border-top). Font validation page sebelumnya Inter.

## Perbaikan yang dilakukan
- **Design system** di `resources/css/app.css`: token warna, radius, shadow,
  `ui-page`, `ui-card`, `ui-card-head`, `ui-btn` (primary/secondary/quiet/
  danger/success/sm/block), `ui-input/select/textarea/file`, `ui-form-grid`,
  `ui-badge` (success/warning/danger/info), `ui-stat`, `ui-empty`, `ui-list-row`,
  `ui-table-wrap`. Seluruh kontrol memiliki target sentuh minimum 44px di mobile.
- **Shell panel mobile-first** (`layouts/panel.blade.php`):
  - top bar ringkas dengan judul halaman di mobile, pencarian, notifikasi,
    menu profil;
  - drawer dengan ikon per menu + dukungan tombol Escape;
  - bottom dock modern dengan ikon SVG nyata (bukan `•`), penanda aktif,
    safe-area, dan ruang konten bawah yang cukup;
  - ruang kosong header dihilangkan pada halaman tanpa aksi.
- **Dashboard**: statistik ringkas dengan ikon, pintasan aksi cepat, antrean
  ACC dengan aksi per item, layout dua kolom di desktop (8/4), empty state
  informatif.
- **Daftar resource**: stat ringkas 3 kolom di mobile, toolbar filter rapi,
  kartu mobile menampilkan hingga 3 metadata dengan badge status berwarna
  sesuai makna, tabel desktop dengan lebar kolom terkendali, empty state
  dengan penyebab dan aksi.
- **Form**: layout dua kolom (form + rail ringkasan/tips), kontrol seragam,
  select wajib punya placeholder, tombol aksi konsisten, preview template
  surat lebih rapi.
- **Detail record**: header kartu, grid metadata responsif, seluruh form
  inline memakai kontrol seragam, tombol aksi tersusun rapi di mobile.
- **Kalender**: stat ringkas 3 kolom, grid lebih nyaman di layar kecil,
  sidebar agenda modern dan tetap scroll internal di desktop.
- **Login & halaman publik**: redesign mobile-first dengan panel brand solid,
  form `ui-card`, heading jelas, tombol 44px+, kartu hasil pelacakan/QR yang
  ringkas (tanpa glass, gradient, atau shadow berlebihan), scanner QR area
  yang wajar. Halaman validasi (surat & nota) memakai style yang sama.
- **Halaman admin lain** (ACC, notifikasi, profil, pengaturan, peran, exception,
  backup, API, optimalisasi, impor buku tamu, manual book, undangan) dinormalkan
  memakai komponen bersama; atribut `class` duplikat diperbaiki; tabel peran
  dapat digulir horizontal di layar sempit.
- **Halaman error** disederhanakan memakai kartu dan tombol yang sama.
- Font seluruh halaman web tetap **Plus Jakarta Sans**.

## Hasil verifikasi
- `npm run build` sukses; kelas design system terkompilasi ke CSS produksi.
- Smoke test seluruh resource panel App/Admin/Super Admin + halaman khusus:
  tidak ada error 500 (`tests/Feature/AuditMenuPanelTest.php`).
- Seluruh test: **194 passed**.
