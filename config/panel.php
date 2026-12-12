<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Resource per panel
    |--------------------------------------------------------------------------
    |
    | Satu ResourceController melayani semua daftar + form. Yang berbeda hanya
    | konfigurasi di bawah ini: model, judul, kolom tabel, field form, dan izin
    | Spatie yang dipakai Policy.
    |
    | `columns`  : kolom daftar  => [label, tipe(list|badge|date|file), lebar]
    | `fields`   : field form    => [label, tipe(text|textarea|select|date|file|hidden),
    |                               aturan validasi]
    | `permission`: awalan izin Spatie. Policy tetap yang memutuskan per-record.
    |
    */

    'panels' => [

        'app' => [
            'title' => 'Menu Saya',
            'resources' => [
                'surat-masuk' => [
                    'model' => App\Models\SuratMasuk::class,
                    'title' => 'Surat Masuk',
                    'group' => 'Persuratan',
                    'permission' => 'surat::masuk',
                    'columns' => [
                        'nomor_surat' => ['Nomor', 'text'],
                        'pengirim' => ['Pengirim', 'text'],
                        'perihal' => ['Perihal', 'text'],
                        'tanggal_surat' => ['Tanggal', 'date'],
                        'statusSurat.nama' => ['Tahap', 'badge'],
                    ],
                    'fields' => [
                        'nomor_surat' => ['Nomor Surat', 'text', 'required|string|max:255'],
                        'nomor_agenda' => ['Nomor Agenda', 'text', 'nullable|string|max:255'],
                        'tanggal_surat' => ['Tanggal Surat', 'date', 'required|date'],
                        'tanggal_diterima' => ['Tanggal Diterima', 'date', 'nullable|date'],
                        'pengirim' => ['Pengirim', 'text', 'required|string|max:255'],
                        'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                        // Klasifikasi ANRI: menentukan retensi arsip naskah ini
                        // (lihat Perka ANRI 13/2014 — pola 2/5/10 tahun).
                        'kode_fungsi' => ['Kode Masalah (Fungsi)', 'master', 'nullable|string'],
                            'jenis_naskah' => ['Jenis Naskah Dinas', 'master', 'nullable|string'],
                            'keamanan' => ['Tingkat Keamanan', 'master', 'nullable|string'],
                            'kecepatan' => ['Kecepatan Penyampaian', 'master', 'nullable|string'],
                        'sifat' => ['Sifat', 'select', 'required|in:Biasa,Segera,Sangat Segera,Rahasia', [
                            'Biasa' => 'Biasa', 'Segera' => 'Segera',
                            'Sangat Segera' => 'Sangat Segera', 'Rahasia' => 'Rahasia',
                        ]],
                        'tujuan_user_id' => ['Ditujukan Kepada', 'user', 'nullable|exists:users,id'],
                        'isi_ringkas' => ['Ringkasan', 'textarea', 'nullable|string'],
                        'file' => ['Surat Pindai (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
                'surat-keluar' => [
                    'model' => App\Models\SuratKeluar::class,
                    'title' => 'Surat Keluar',
                    'group' => 'Persuratan',
                    'permission' => 'surat::keluar',
                    'columns' => [
                        'nomor_surat' => ['Nomor', 'text'],
                        'tujuan' => ['Tujuan', 'text'],
                        'perihal' => ['Perihal', 'text'],
                        'tanggal_surat' => ['Tanggal', 'date'],
                        'statusSurat.nama' => ['Tahap', 'badge'],
                    ],
                    'fields' => [
                        'nomor_surat' => ['Nomor Surat', 'text', 'required|string|max:255'],
                        'tanggal_surat' => ['Tanggal Surat', 'date', 'required|date'],
                        'tujuan' => ['Tujuan', 'text', 'required|string|max:255'],
                        'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                        'kode_fungsi' => ['Kode Masalah (Fungsi)', 'master', 'nullable|string'],
                            'jenis_naskah' => ['Jenis Naskah Dinas', 'master', 'nullable|string'],
                            'keamanan' => ['Tingkat Keamanan', 'master', 'nullable|string'],
                            'kecepatan' => ['Kecepatan Penyampaian', 'master', 'nullable|string'],
                        'sifat' => ['Sifat', 'select', 'required|in:Biasa,Segera,Sangat Segera,Rahasia', [
                            'Biasa' => 'Biasa', 'Segera' => 'Segera',
                            'Sangat Segera' => 'Sangat Segera', 'Rahasia' => 'Rahasia',
                        ]],
                        'penandatangan_id' => ['Penandatangan', 'user', 'required|exists:users,id'],
                        'isi_surat' => ['Isi Surat', 'textarea', 'nullable|string'],
                        'file' => ['Naskah / Lampiran (PDF)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
                'disposisi' => [
                    'model' => App\Models\Disposisi::class,
                    'title' => 'Disposisi',
                    'group' => 'Persuratan',
                    'permission' => 'disposisi',
                    'columns' => [
                        'suratMasuk.nomor_surat' => ['Surat', 'text'],
                        'kepadaUser.name' => ['Kepada', 'text'],
                        'instruksi' => ['Instruksi', 'text'],
                        'prioritas' => ['Prioritas', 'badge'],
                        'status' => ['Status', 'badge'],
                    ],
                    'fields' => [
                        'surat_masuk_id' => ['Surat Masuk', 'surat', 'required|exists:surat_masuks,id'],
                        'kepada_user_id' => ['Disposisikan Kepada', 'user', 'required|exists:users,id'],
                        'instruksi' => ['Instruksi', 'textarea', 'required|string'],
                        'prioritas' => ['Prioritas', 'select', 'required|in:Rendah,Normal,Tinggi,Segera', [
                            'Rendah' => 'Rendah', 'Normal' => 'Normal',
                            'Tinggi' => 'Tinggi', 'Segera' => 'Segera',
                        ]],
                        'batas_waktu' => ['Batas Waktu', 'date', 'nullable|date'],
                        'file' => ['Lampiran Disposisi (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
                'splaner' => [
                    'model' => App\Models\Splaner::class,
                    'title' => 'Agenda Saya',
                    'group' => 'Agenda & Arsip',
                    'permission' => 'splaner',
                    'columns' => [
                        'title' => ['Kegiatan', 'text'],
                        'start_time' => ['Mulai', 'date'],
                        'location' => ['Lokasi', 'text'],
                        'status' => ['Status', 'badge'],
                    ],
                    'fields' => [
                        'title' => ['Judul Kegiatan', 'text', 'required|string|max:255'],
                        'start_time' => ['Mulai', 'date', 'required|date'],
                        'end_time' => ['Selesai', 'date', 'nullable|date'],
                        'location' => ['Lokasi', 'text', 'nullable|string|max:255'],
                        'description' => ['Keterangan', 'textarea', 'nullable|string'],
                        'file' => ['Dokumen Undangan (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                        'surat_masuk_id' => ['Dari Surat Masuk', 'select', 'nullable|integer', []],
                    ],
                ],
                'notulensi' => [
                    'model' => App\Models\Notulensi::class,
                    'title' => 'Notulensi',
                    'group' => 'Agenda & Arsip',
                    'permission' => 'notulensi',
                    'columns' => [
                        'agenda' => ['Agenda', 'text'],
                        'tanggal' => ['Tanggal', 'date'],
                        'tempat' => ['Tempat', 'text'],
                        'status' => ['Status', 'badge'],
                    ],
                    'fields' => [
                        'tanggal' => ['Tanggal', 'date', 'required|date'],
                        'tempat' => ['Tempat', 'text', 'required|string|max:255'],
                        'agenda' => ['Agenda Rapat', 'text', 'required|string|max:255'],
                        'pimpinan_rapat' => ['Pimpinan Rapat', 'text', 'required|string|max:255'],
                        'notulis_id' => ['Notulis', 'user', 'required|exists:users,id'],
                        'peserta' => ['Peserta', 'textarea', 'nullable|string'],
                        'isi_notulensi' => ['Isi Notulensi', 'textarea', 'required|string'],
                    ],
                ],
                'arsip-digital' => [
                    'model' => App\Models\ArsipDigital::class,
                    'title' => 'Arsip Digital',
                    'group' => 'Agenda & Arsip',
                    'permission' => 'arsip::digital',
                    'columns' => [
                        'judul' => ['Judul', 'text'],
                        'original_name' => ['Berkas', 'text'],
                        'created_at' => ['Diunggah', 'date'],
                    ],
                    'fields' => [
                        'judul' => ['Judul', 'text', 'required|string|max:255'],
                        'file' => ['Berkas', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
                'arsip' => [
                    'model' => App\Models\Arsip::class,
                    'title' => 'Arsip',
                    'group' => 'Agenda & Arsip',
                    'permission' => 'arsip',
                    'columns' => [
                        'nomor_arsip' => ['Nomor Arsip', 'text'],
                        'nama_berkas' => ['Berkas', 'text'],
                        'tanggal_cipta' => ['Tanggal Cipta', 'date'],
                        'status_arsip' => ['Status', 'badge'],
                    ],
                    'fields' => [
                        'klasifikasi_arsip_id' => ['Klasifikasi', 'klasifikasi', 'required|exists:klasifikasi_arsips,id'],
                        'nomor_arsip' => ['Nomor Arsip', 'text', 'required|string|max:255'],
                        'nama_berkas' => ['Nama Berkas', 'text', 'required|string|max:255'],
                        'tingkat_perkembangan' => ['Tingkat Perkembangan', 'text', 'nullable|string|max:100'],
                        'sifat_arsip' => ['Sifat Arsip', 'text', 'nullable|string|max:100'],
                        'tanggal_cipta' => ['Tanggal Cipta', 'date', 'required|date'],
                        'file' => ['Berkas Arsip', 'file', 'nullable|file|max:20480'],
                    ],
                ],
                'buku-tamu' => [
                    'model' => App\Models\BukuTamu::class,
                    'title' => 'Buku Tamu',
                    'group' => 'Buku Bantu',
                    'permission' => 'buku::tamu',
                    'columns' => [
                        'nama_lengkap' => ['Nama', 'text'],
                        'instansi_asal' => ['Instansi', 'text'],
                        'nama_tujuan' => ['Dituju', 'text'],
                        'waktu_kunjungan' => ['Waktu', 'date'],
                        'status' => ['Status', 'badge'],
                    ],
                    'fields' => [],
                ],
                'nota-dinas' => [
                    'model' => App\Models\NotaDinas::class,
                    'title' => 'Nota Dinas',
                    'group' => 'Persuratan',
                    'permission' => 'nota::dinas',
                    'columns' => [
                        'nomor_nota' => ['Nomor', 'text'],
                        'perihal' => ['Perihal', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [
                        'nomor_nota' => ['Nomor Nota', 'text', 'required|string|max:255'],
                        'tanggal' => ['Tanggal', 'date', 'required|date'],
                        'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                        // Kategori menentukan retensi arsipnya (DPB/BPU/Laporan Kerja).
                        'kategori_nota_dinas_id' => ['Kategori', 'select', 'required|integer', []],
                        'tujuan_user_id' => ['Ditujukan Kepada', 'user', 'required|integer'],
                        'isi_nota' => ['Isi Nota', 'textarea', 'nullable|string'],
                        'file' => ['Scan / Foto Bukti (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
            ],
        ],

        'admin' => [
            'title' => 'Administrasi',
            'resources' => [
                'surat-masuk' => [
                        'model' => App\Models\SuratMasuk::class,
                        'title' => 'Surat Masuk',
                        'group' => 'Persuratan',
                        'permission' => 'surat::masuk',
                        'columns' => [
                            'nomor_surat' => ['Nomor', 'text'],
                            'pengirim' => ['Pengirim', 'text'],
                            'perihal' => ['Perihal', 'text'],
                            'tanggal_surat' => ['Tanggal', 'date'],
                            'statusSurat.nama' => ['Tahap', 'badge'],
                        ],
                        'fields' => [
                            'nomor_surat' => ['Nomor Surat', 'text', 'required|string|max:255'],
                            'tanggal_surat' => ['Tanggal Surat', 'date', 'required|date'],
                            'pengirim' => ['Pengirim', 'text', 'required|string|max:255'],
                            'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                            'sifat' => ['Sifat', 'select', 'required|string', [
                                'Biasa' => 'Biasa', 'Segera' => 'Segera',
                                'Sangat Segera' => 'Sangat Segera', 'Rahasia' => 'Rahasia',
                            ]],
                            'kode_fungsi' => ['Kode Masalah (Fungsi)', 'master', 'nullable|string'],
                            'jenis_naskah' => ['Jenis Naskah Dinas', 'master', 'nullable|string'],
                            'keamanan' => ['Tingkat Keamanan', 'master', 'nullable|string'],
                            'kecepatan' => ['Kecepatan Penyampaian', 'master', 'nullable|string'],
                            'isi_ringkas' => ['Ringkasan', 'textarea', 'nullable|string'],
                            'file' => ['Surat Pindai (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                        ],
                ],
                'surat-keluar' => [
                        'model' => App\Models\SuratKeluar::class,
                        'title' => 'Surat Keluar',
                        'group' => 'Persuratan',
                        'permission' => 'surat::keluar',
                        'columns' => [
                            'nomor_surat' => ['Nomor', 'text'],
                            'tujuan' => ['Tujuan', 'text'],
                            'perihal' => ['Perihal', 'text'],
                            'tanggal_surat' => ['Tanggal', 'date'],
                            'statusSurat.nama' => ['Tahap', 'badge'],
                        ],
                        'fields' => [
                            'nomor_surat' => ['Nomor Surat', 'text', 'required|string|max:255'],
                            'tanggal_surat' => ['Tanggal Surat', 'date', 'required|date'],
                            'tujuan' => ['Tujuan', 'text', 'required|string|max:255'],
                            'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                            'sifat' => ['Sifat', 'select', 'required|string', [
                                'Biasa' => 'Biasa', 'Segera' => 'Segera',
                                'Sangat Segera' => 'Sangat Segera', 'Rahasia' => 'Rahasia',
                            ]],
                            'penandatangan_id' => ['Penandatangan', 'user', 'required|exists:users,id'],
                            'isi_surat' => ['Isi Surat', 'textarea', 'nullable|string'],
                            'file' => ['Naskah / Lampiran (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                        ],
                ],
                'disposisi' => [
                        'model' => App\Models\Disposisi::class,
                        'title' => 'Disposisi',
                        'group' => 'Persuratan',
                        'permission' => 'disposisi',
                        'columns' => [
                            'suratMasuk.nomor_surat' => ['Surat', 'text'],
                            'kepadaUser.name' => ['Kepada', 'text'],
                            'isi_disposisi' => ['Isi', 'text'],
                            'status' => ['Status', 'badge'],
                        ],
                        'fields' => [
                            'isi_disposisi' => ['Isi Disposisi', 'textarea', 'required|string'],
                        ],
                ],
                'nota-dinas' => [
                    'model' => App\Models\NotaDinas::class,
                    'title' => 'Nota Dinas',
                    'group' => 'Persuratan',
                    'permission' => 'nota::dinas',
                    'columns' => [
                        'nomor_nota' => ['Nomor', 'text'],
                        'perihal' => ['Perihal', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [
                        'nomor_nota' => ['Nomor Nota', 'text', 'required|string|max:255'],
                        'tanggal' => ['Tanggal', 'date', 'required|date'],
                        'perihal' => ['Perihal', 'text', 'required|string|max:255'],
                        'kategori_nota_dinas_id' => ['Kategori', 'select', 'required|integer', []],
                        'tujuan_user_id' => ['Ditujukan Kepada', 'user', 'required|integer'],
                        'isi_nota' => ['Isi Nota', 'textarea', 'nullable|string'],
                        'file' => ['Scan / Foto Bukti (PDF/JPG/PNG)', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                    ],
                ],
                'review-surat' => [
                    'model' => App\Models\ReviewSurat::class,
                    'title' => 'Review Surat',
                    'group' => 'Persuratan',
                    'permission' => 'review::surat',
                    'columns' => [
                        'suratKeluar.nomor_surat' => ['Surat', 'text'],
                        'reviewer.name' => ['Reviewer', 'text'],
                        'status' => ['Status', 'badge'],
                        'reviewed_at' => ['Direview', 'date'],
                    ],
                    'fields' => [
                        'status' => ['Status', 'text', 'required|string|max:50'],
                        'catatan' => ['Catatan', 'textarea', 'nullable|string'],
                    ],
                ],
                'splaner' => [
                        'model' => App\Models\Splaner::class,
                        'title' => 'Agenda Saya',
                        'group' => 'Agenda & Arsip',
                        'permission' => 'splaner',
                        'columns' => [
                            'title' => ['Kegiatan', 'text'],
                            'start_time' => ['Mulai', 'date'],
                            'location' => ['Lokasi', 'text'],
                            'status' => ['Status', 'badge'],
                        ],
                        'fields' => [
                            'title' => ['Judul Kegiatan', 'text', 'required|string|max:255'],
                            'start_time' => ['Mulai', 'date', 'required|date'],
                            'end_time' => ['Selesai', 'date', 'nullable|date'],
                            'location' => ['Lokasi', 'text', 'nullable|string|max:255'],
                            'description' => ['Keterangan', 'textarea', 'nullable|string'],
                        ],
                ],
                'notulensi' => [
                        'model' => App\Models\Notulensi::class,
                        'title' => 'Notulensi',
                        'group' => 'Agenda & Arsip',
                        'permission' => 'notulensi',
                        'columns' => [
                            'judul' => ['Judul', 'text'],
                            'tanggal' => ['Tanggal', 'date'],
                            'status' => ['Status', 'badge'],
                        ],
                        'fields' => [
                            'judul' => ['Judul', 'text', 'required|string|max:255'],
                            'tanggal' => ['Tanggal', 'date', 'required|date'],
                            'isi' => ['Isi Notulensi', 'textarea', 'nullable|string'],
                        ],
                ],
                'arsip-digital' => [
                        'model' => App\Models\ArsipDigital::class,
                        'title' => 'Arsip Digital',
                        'group' => 'Agenda & Arsip',
                        'permission' => 'arsip::digital',
                        'columns' => [
                            'judul' => ['Judul', 'text'],
                            'original_name' => ['Berkas', 'text'],
                            'created_at' => ['Diunggah', 'date'],
                        ],
                        'fields' => [
                            'judul' => ['Judul', 'text', 'required|string|max:255'],
                            'file' => ['Berkas', 'file', 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png'],
                        ],
                ],
                'buku-tamu' => [
                        'model' => App\Models\BukuTamu::class,
                        'title' => 'Buku Tamu',
                        'group' => 'Buku Bantu',
                        'permission' => 'buku::tamu',
                        'columns' => [
                            'nama_lengkap' => ['Nama', 'text'],
                            'instansi_asal' => ['Instansi', 'text'],
                            'nama_tujuan' => ['Dituju', 'text'],
                            'waktu_kunjungan' => ['Waktu', 'date'],
                            'status' => ['Status', 'badge'],
                        ],
                        'fields' => [],
                ],
                'tembusan' => [
                    'model' => App\Models\Tembusan::class,
                    'title' => 'Tembusan',
                    'group' => 'Buku Bantu',
                    'permission' => 'tembusan',
                    'columns' => [
                        'suratMasuk.nomor_surat' => ['Surat', 'text'],
                        'user.name' => ['Penerima', 'text'],
                    ],
                    'fields' => [],
                ],
                // --------------------------------------- master tata naskah dinas
                'kode-masalah' => [
                    'model' => App\Models\KodeMasalah::class,
                    'title' => 'Kode Masalah (Fungsi)',
                    'group' => 'Master Tata Naskah',
                    'permission' => 'tata::naskah',
                    'columns' => [
                        'kode' => ['Kode', 'text'],
                        'nama' => ['Nama', 'text'],
                        'kelompok' => ['Kelompok', 'badge'],
                        'keterangan' => ['Keterangan', 'text'],
                    ],
                    'fields' => [
                        'kode' => ['Kode (mis. HK/000)', 'text', 'required|string|max:20'],
                        'nama' => ['Nama', 'text', 'required|string|max:100'],
                        'kelompok' => ['Kelompok', 'select', 'required|string', [
                            'fasilitatif' => 'Fasilitatif (penunjang)',
                            'substantif' => 'Substantif (tugas pokok)',
                        ]],
                        'keterangan' => ['Keterangan', 'textarea', 'nullable|string|max:255'],
                        'urutan' => ['Urutan', 'text', 'nullable|integer|min:0'],
                    ],
                ],

                'tingkat-keamanan' => [
                    'model' => App\Models\TingkatKeamanan::class,
                    'title' => 'Tingkat Keamanan',
                    'group' => 'Master Tata Naskah',
                    'permission' => 'tata::naskah',
                    'columns' => [
                        'kode' => ['Kode', 'text'],
                        'nama' => ['Nama', 'text'],
                        'bobot' => ['Bobot', 'text'],
                        'akibat' => ['Akibat bila terbuka', 'text'],
                    ],
                    'fields' => [
                        'kode' => ['Kode (SR/R/TK/B)', 'text', 'required|string|max:5'],
                        'nama' => ['Nama', 'text', 'required|string|max:60'],
                        'bobot' => ['Bobot (makin besar makin ketat)', 'text', 'required|integer|min:1|max:9'],
                        'akibat' => ['Akibat bila terbuka', 'textarea', 'nullable|string|max:255'],
                    ],
                ],

                'kecepatan-naskah' => [
                    'model' => App\Models\KecepatanNaskah::class,
                    'title' => 'Kecepatan Penyampaian',
                    'group' => 'Master Tata Naskah',
                    'permission' => 'tata::naskah',
                    'columns' => [
                        'kode' => ['Kode', 'text'],
                        'nama' => ['Nama', 'text'],
                        'jam' => ['Tenggat (jam)', 'text'],
                        'keterangan' => ['Keterangan', 'text'],
                    ],
                    'fields' => [
                        'kode' => ['Kode', 'text', 'required|string|max:30'],
                        'nama' => ['Nama', 'text', 'required|string|max:60'],
                        'jam' => ['Tenggat penanganan (jam)', 'text', 'required|integer|min:1|max:720'],
                        'keterangan' => ['Keterangan', 'textarea', 'nullable|string|max:255'],
                        'urutan' => ['Urutan', 'text', 'nullable|integer|min:0'],
                    ],
                ],

                'jenis-naskah' => [
                    'model' => App\Models\JenisNaskah::class,
                    'title' => 'Jenis Naskah Dinas',
                    'group' => 'Master Tata Naskah',
                    'permission' => 'tata::naskah',
                    'columns' => [
                        'nama' => ['Nama', 'text'],
                        'kelompok' => ['Kelompok', 'badge'],
                    ],
                    'fields' => [
                        'kode' => ['Kode', 'text', 'required|string|max:40'],
                        'nama' => ['Nama', 'text', 'required|string|max:80'],
                        'kelompok' => ['Kelompok', 'select', 'required|string', [
                            'Arahan' => 'Arahan',
                            'Korespondensi Internal' => 'Korespondensi Internal',
                            'Korespondensi Eksternal' => 'Korespondensi Eksternal',
                            'Khusus' => 'Khusus',
                        ]],
                        'keterangan' => ['Keterangan', 'textarea', 'nullable|string|max:255'],
                        'urutan' => ['Urutan', 'text', 'nullable|integer|min:0'],
                    ],
                ],

                // ---------------------------------------------------- master kategori
                'klasifikasi-arsip' => [
                    'model' => App\Models\KlasifikasiArsip::class,
                    'title' => 'Klasifikasi & Retensi Arsip',
                    'group' => 'Master Kategori',
                    'permission' => 'klasifikasi::arsip',
                    'columns' => [
                        'kode' => ['Kode', 'text'],
                        'nama' => ['Nama', 'text'],
                        'nilai_guna' => ['Nilai Guna', 'badge'],
                        'retensi_aktif' => ['Aktif (th)', 'text'],
                        'retensi_inaktif' => ['Inaktif (th)', 'text'],
                        'nasib_akhir' => ['Nasib Akhir', 'badge'],
                        'dasar_hukum' => ['Dasar Hukum', 'text'],
                    ],
                    'fields' => [
                        'kode' => ['Kode', 'text', 'required|string|max:20'],
                        'nama' => ['Nama Klasifikasi', 'text', 'required|string|max:150'],
                        'nilai_guna' => ['Nilai Guna', 'select', 'required|string', [
                            'administrasi' => 'Administrasi (retensi 2 tahun)',
                            'hukum' => 'Hukum / Informasi / Teknologi (5 tahun)',
                            'keuangan' => 'Pertanggungjawaban Keuangan (10 tahun)',
                            'permanen' => 'Kesejarahan (permanen)',
                        ]],
                        'retensi_aktif' => ['Retensi Aktif (tahun)', 'text', 'required|numeric|min:0|max:50'],
                        'retensi_inaktif' => ['Retensi Inaktif (tahun)', 'text', 'required|numeric|min:0|max:50'],
                        'nasib_akhir' => ['Nasib Akhir', 'select', 'required|string', [
                            'Musnah' => 'Musnah',
                            'Dinilai Kembali' => 'Dinilai Kembali',
                            'Permanen' => 'Permanen',
                        ]],
                        'dasar_hukum' => ['Dasar Hukum', 'text', 'nullable|string|max:190'],
                        'keterangan' => ['Keterangan', 'textarea', 'nullable|string|max:500'],
                    ],
                ],

                'kategori-nota-dinas' => [
                    'model' => App\Models\KategoriNotaDinas::class,
                    'title' => 'Kategori Nota Dinas',
                    'group' => 'Master Kategori',
                    'permission' => 'kategori::nota::dinas',
                    'columns' => [
                        'kode' => ['Kode', 'text'],
                        'name' => ['Nama', 'text'],
                        'nilai_guna' => ['Nilai Guna', 'badge'],
                        'klasifikasi_kode' => ['Klasifikasi Arsip', 'text'],
                    ],
                    'fields' => [
                        'kode' => ['Kode', 'text', 'required|string|max:20'],
                        'name' => ['Nama Kategori', 'text', 'required|string|max:100'],
                        'description' => ['Keterangan', 'textarea', 'nullable|string|max:500'],
                        'nilai_guna' => ['Nilai Guna', 'select', 'required|string', [
                            'administrasi' => 'Administrasi (2 tahun)',
                            'hukum' => 'Hukum (5 tahun)',
                            'keuangan' => 'Keuangan (10 tahun)',
                            'permanen' => 'Permanen',
                        ]],
                        'klasifikasi_kode' => ['Kode Klasifikasi Arsip', 'text', 'nullable|string|max:30'],
                    ],
                ],

                'status-surat' => [
                    'model' => App\Models\StatusSurat::class,
                    'title' => 'Tahap Surat',
                    'group' => 'Pengaturan',
                    'permission' => 'status::surat',
                    'columns' => [
                        'nama' => ['Nama Tahap', 'text'],
                        'urutan' => ['Urutan', 'text'],
                        'warna' => ['Warna', 'badge'],
                    ],
                    'fields' => [
                        'nama' => ['Nama', 'text', 'required|string|max:50'],
                        'urutan' => ['Urutan', 'text', 'required|numeric'],
                        'warna' => ['Warna', 'text', 'nullable|string|max:30'],
                    ],
                ],
                'template-surat' => [
                    'model' => App\Models\TemplateSurat::class,
                    'title' => 'Template Surat',
                    'group' => 'Pengaturan',
                    'permission' => 'template::surat',
                    'columns' => [
                        'nama' => ['Nama Template', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [
                        'nama' => ['Nama', 'text', 'required|string|max:255'],
                        'isi' => ['Isi Template', 'textarea', 'nullable|string'],
                    ],
                ],
                'user-delegation' => [
                    'model' => App\Models\UserDelegation::class,
                    'title' => 'Delegasi (Plh)',
                    'group' => 'Pengaturan',
                    'permission' => 'user::delegation',
                    'columns' => [
                        'user.name' => ['Pejabat', 'text'],
                        'delegate.name' => ['Pelaksana (Plh)', 'text'],
                        'start_date' => ['Mulai', 'date'],
                        'end_date' => ['Selesai', 'date'],
                        'is_active' => ['Aktif', 'badge'],
                    ],
                    'fields' => [],
                ],
                'manual-book' => [
                    'model' => App\Models\ManualBook::class,
                    'title' => 'Manual Book',
                    'group' => 'Pengaturan',
                    'permission' => 'manual::book',
                    'columns' => [
                        'judul' => ['Judul', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [
                        'judul' => ['Judul', 'text', 'required|string|max:255'],
                        'isi' => ['Isi', 'textarea', 'nullable|string'],
                    ],
                ],
            ],
        ],

        'superadmin' => [
            'title' => 'Super Admin',
            'resources' => [
                'users' => [
                    'model' => App\Models\User::class,
                    'title' => 'Pengguna',
                    'group' => 'Manajemen Sistem',
                    'permission' => 'user',
                    'columns' => [
                        'name' => ['Nama', 'text'],
                        'username' => ['Username', 'text'],
                        'email' => ['Email', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [
                        'name' => ['Nama', 'text', 'required|string|max:255'],
                        'username' => ['Username', 'text', 'required|string|max:100'],
                        'email' => ['Email', 'text', 'required|email|max:255'],
                    ],
                ],
                'activity-log' => [
                    'model' => Spatie\Activitylog\Models\Activity::class,
                    'title' => 'Log Aktivitas',
                    'group' => 'Manajemen Sistem',
                    'permission' => 'activity',
                    'columns' => [
                        'description' => ['Aktivitas', 'text'],
                        'subject_type' => ['Objek', 'text'],
                        'causer_id' => ['Oleh', 'text'],
                        'created_at' => ['Waktu', 'date'],
                    ],
                    'fields' => [],
                ],
                'permissions' => [
                    'model' => Spatie\Permission\Models\Permission::class,
                    'title' => 'Izin',
                    'group' => 'Manajemen Sistem',
                    'permission' => 'permission',
                    'columns' => [
                        'name' => ['Nama Izin', 'text'],
                        'guard_name' => ['Guard', 'text'],
                        'created_at' => ['Dibuat', 'date'],
                    ],
                    'fields' => [],
                ],
                'roles' => [
                    'model' => App\Models\Role::class,
                    'title' => 'Peran',
                    'group' => 'Manajemen Sistem',
                    'permission' => 'role',
                    'columns' => [
                        'name' => ['Peran', 'text'],
                        'guard_name' => ['Guard', 'text'],
                    ],
                    'fields' => [],
                ],
            ],
        ],
    ],
];
