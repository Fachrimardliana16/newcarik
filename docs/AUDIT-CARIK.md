# Audit Carik — Tampilan, Alur Persuratan, dan Pembatasan Akses

**Target:** `D:\Projects\carik2` (Laravel 13.46 · Livewire 4.4 · Tailwind 3.4 · tanpa Filament)
**Tanggal:** 12 Desember 2026
**Metode:** pembacaan sumber + uji HTTP berlapis per peran + uji PHPUnit (136 tes)

---

## 1. Ringkasan

| Area | Status | Catatan |
|---|---|---|
| Ikon sidebar | **Diperbaiki** | `surat masuk` & `surat keluar` diganti glyph Heroicons yang benar |
| Layout desktop | **Baik** | Sidebar `h-dvh` + sticky, footer tidak ikut scroll |
| Layout mobile | **Baik** | Sidebar → dock bawah 5 menu, target ≥44px |
| Pembatasan panel | **Baik** | 200/403 sesuai peran, diverifikasi 3 akun |
| Pembatasan fitur | **Diperbaiki** | sebelumnya semua peran punya 475 izin — sekarang 21–192 |
| Alur ACC bertingkat | **Sebagian** | rantai tahap dijaga di level model; tombol ACC baru di halaman detail |
| Alur disposisi | **Baik** | service + observer utuh, 19 tes |
| Alur TTE | **Baik** | tanda tangan + verifikasi publik 200/404 |
| Alur arsip/retensi | **Baik** | 12 tes retensi lulus |

---

## 2. Temuan dan perbaikan

### T-01 — Ikon "Surat Masuk" tidak terbaca `SELESAI`

Path SVG-nya hanya 202 karakter dengan 4 segmen dan bentuknya menyerupai daftar garis, bukan kotak surat. Diganti glyph inbox penuh (kotak + panah) dan paper-airplane untuk surat keluar.

### T-02 — Staf dapat membuka halaman Peran & Izin `SELESAI`

`/app/manajemen/peran` menjawab **200** untuk akun `staf1`, `kabag1`, dan `dirut`. Penyebab: `RoleController::index()` tidak punya penjaga, dan Policy `Role` hanya diperiksa di route grup — tidak pada controller.

Perbaikan: `abort_unless(hasRole('super_admin'), 403)` ditambahkan di `index()` **dan** `edit()`.

### T-03 — `/pengaturan` terbuka untuk semua peran `SELESAI`

`SettingsController::edit()` tidak memeriksa peran (hanya `update()` yang memeriksa). Ditambahkan penjaga `super_admin`/`admin`.

### T-04 — Semua peran memegang SELURUH izin `SELESAI` — **temuan paling berat**

```
SEBELUM:  staff 475 · kepala_bagian 475 · direktur 475 · admin 475
          staf punya: delete_user, delete_role, force_delete_user
```

Pembatasan hanya terjadi di pintu panel: staf tidak bisa masuk `/admin`, tetapi **jika** suatu saat ada route yang lupa dijaga, staf memegang izin menghapus pengguna dan peran.

Perbaikan: `PermissionSeeder` sekarang punya **matriks peran → subjek → aksi**:

```
SESUDAH:  super_admin 475 · admin 192 · sekretaris 48
          kepala_bagian 32 · staff 28 · direktur 21
```

### T-05 — Filter matriks izin salah memotong aksi multi-kata `SELESAI`

Percobaan pertama menghasilkan `admin 112` izin dan membuat `/app/surat-masuk` **403** untuk semua peran non-super. Penyebab: `view_any_surat::masuk` dipotong pada `_` pertama menjadi aksi `view`, sehingga subjek `any_surat::masuk` tidak pernah cocok. Diperbaiki dengan mencoba awalan aksi terpanjang lebih dulu.

---

## 3. Matriks akses terverifikasi

Uji HTTP nyata, 5 akun, setelah perbaikan:

| Halaman | staff | kabag | direktur | admin | super |
|---|---|---|---|---|---|
| `/app` | 200 | 200 | 200 | 200 | 200 |
| `/app/surat-masuk` | 200 | 200 | 200 | 200 | 200 |
| `/app/surat-keluar` | 200 | 200 | 200 | 200 | 200 |
| `/app/splaner` | 200 | 200 | 200 | 200 | 200 |
| `/app/buku-tamu` | 403 | 403 | 403 | 200 | 200 |
| `/app/arsip-digital` | 403 | 403 | 403 | 200 | 200 |
| `/app/pengaturan` | 403 | 403 | 403 | 200 | 200 |
| `/app/manajemen/peran` | 403 | 403 | 403 | 403 | 200 |
| `/admin` dan isinya | 403 | 403 | 403 | 200 | 200 |
| `/superadmin` dan isinya | 403 | 403 | 403 | 403 | 200 |

Sesuai permintaan: `super_admin` → 3 panel · `admin` → admin + app · `user/staff` → app saja.

---

## 4. Alur standar persuratan — kondisi

### Surat masuk
registrasi → verifikasi → disposisi → arsip. Observer membuat `Arsip` otomatis saat status `Selesai`, QR dibuat saat surat keluar dibuat. **Baik.**

### ACC bertingkat
Rantai `Draft → Review → Signed → Sent → Archived` dijaga `ApprovalChain` + trait `GuardsApprovalChain` pada event `updating` model, sehingga lompatan tahap ditolak di semua jalur (controller, tinker, impor), bukan hanya di tombol.

**Kekurangan:** tombol ACC hanya ada di halaman detail surat masuk; aksi tanda tangan ada di halaman detail surat keluar. **Belum ada daftar "Menunggu ACC saya"** — petugas harus membuka daftar dan mencari satu-satu. Ini yang paling terasa dalam pemakaian harian.

### Disposisi
`DisposisiRoutingService` + observer notifikasi + 19 tes unit. **Baik.**

### TTE
Kunci RSA 2048 per pengguna, tanda tangan atas payload deterministik, verifikasi publik lewat `/validate/{kode}`. Dukungan Plh (delegasi) berfungsi. **Baik.**

### Arsip & retensi
Klasifikasi + JRA, fase aktif/inaktif/usul-musnah dihitung dari tahun, 12 tes. **Baik.**

---

## 5. Tampilan — hasil audit

**Konsisten dan baik**
- Palet tunggal: `#1E40AF` primer, `#F1F5F9` kanvas, putih untuk kartu, emerald/rose untuk status
- Semua form memakai sistem kelas `.rb-form / .rb-input / .rb-select / .rb-textarea / .rb-file`
- Semua tabel memakai `.rb-table` konvensional (rapat, bergaris, hover satu warna)
- Sidebar desktop `h-dvh` sticky — footer "Develop by Departement IT Tirta Perwira © 2027" tidak ikut scroll
- Mobile: sidebar hilang, diganti dock 5 menu ≥44px, panel filter dan dropdown memakai `max-w-[calc(100vw-2rem)]`

**Perlu perhatian**
1. **Dock mobile statis 5 item** — item ke-5 selalu "Buku Tamu" apa pun halamannya. Untuk peran yang tidak punya izin buku tamu, item itu membawa ke 403.
2. **Kalender belum punya tampilan minggu/hari** — hanya bulanan.
3. **Belum ada indikator loading** saat pindah halaman; pada koneksi lambat terasa seperti klik tidak bekerja.
4. **Notifikasi** belum memakai `wire:poll` — angka lonceng hanya berubah saat halaman dimuat ulang.

---

## 6. Rekomendasi berurutan

**Prioritas 1 — memengaruhi pekerjaan harian**
1. Halaman **"Menunggu ACC Saya"** (daftar surat yang tahapnya ada di meja pengguna) — saat ini alur ACC berfungsi tetapi tidak ditemukan pengguna.
2. Dock mobile dinamis: susun dari menu yang benar-benar boleh diakses peran tersebut.

**Prioritas 2 — ketahanan**
3. `wire:poll` 60 detik pada lonceng notifikasi.
4. Indikator loading pada navigasi (Alpine `x-bind` pada `wire:navigate`).

**Prioritas 3 — kelengkapan**
5. Tampilan minggu/hari pada kalender.
6. Uji visual manual (belum pernah dilakukan oleh manusia — semua verifikasi lewat DOM).

---

## 7. Batas audit ini

- **Tampilan tidak dinilai dengan mata.** Semua temuan visual berasal dari struktur DOM dan kelas CSS, bukan tangkapan layar. `browser_exec` tidak tersedia di mesin ini.
- **Uji beban belum dilakukan.**
- **Backup teruji membuat arsip** (232 KB berisi database + berkas), tetapi **pemulihan belum diuji**.
- **Ekspor/impor** diuji dengan satu berkas contoh, belum dengan data bervolume.
