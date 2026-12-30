<?php

namespace App\Support;

/**
 * Menu panel dibangun dari config/panel.php, bukan dari discovery Filament.
 *
 * Grup menu mengikuti kolom `group` tiap resource, dan dock mobile memakai
 * 5 tautan pertama supaya tidak berdesakan di layar kecil.
 */
class PanelMenu
{
    /**
     * Keterangan singkat tiap menu, ditampilkan lewat ikon (i) di sidebar.
     * Kunci mengikuti slug resource, atau kunci khusus untuk menu tetap.
     */
    private const DESKRIPSI = [
        'dashboard' => 'Ringkasan jumlah surat, antrean menunggu ACC, agenda hari ini, dan notifikasi terbaru Anda.',
        'kalender' => 'Tampilan kalender agenda dan jadwal kegiatan Anda dalam mode bulan atau daftar.',
        'peran-izin' => 'Matriks peran pengguna, izin akses, dan panel yang boleh dibuka tiap peran.',
        'exception-log' => 'Catatan kesalahan (exception) aplikasi untuk diagnosis oleh super admin.',

        'surat-masuk' => 'Daftar surat masuk, pencatatan surat baru, dan pemantauan tahap penyelesaiannya.',
        'surat-keluar' => 'Daftar surat keluar, pembuatan naskah, dan pengajuan tanda tangan elektronik.',
        'disposisi' => 'Log/riwayat disposisi surat masuk yang dikirim dan diterima.',
        'nota-dinas' => 'Nota dinas internal beserta kategori dan penerima tujuannya.',
        'splaner' => 'Agenda dan jadwal kegiatan Anda; terintegrasi dengan halaman kalender.',
        'notulensi' => 'Catatan dan hasil rapat, termasuk pengajuan, persetujuan, dan tanda tangan.',
        'arsip-digital' => 'Penyimpanan dan pengelolaan berkas arsip dalam bentuk digital.',
        'arsip' => 'Daftar arsip naskah beserta klasifikasi, retensi, dan statusnya.',
        'buku-tamu' => 'Daftar tamu kunjungan, verifikasi, serta impor dan ekspor data buku tamu.',
        'kode-masalah' => 'Master kode masalah/fungsi untuk klasifikasi naskah dinas.',
        'tingkat-keamanan' => 'Master tingkat keamanan naskah dan akibat bila isinya terbuka.',
        'kecepatan-naskah' => 'Master tingkat kecepatan penyampaian dan tenggat penanganan naskah.',
        'jenis-naskah' => 'Master jenis naskah dinas beserta kelompoknya.',
        'klasifikasi-arsip' => 'Master klasifikasi arsip, jadwal retensi aktif/inaktif, dan nasib akhir arsip.',
        'kategori-nota-dinas' => 'Master kategori nota dinas dan keterkaitannya dengan klasifikasi arsip.',
        'status-surat' => 'Master tahapan status surat beserta urutan dan warnanya.',
        'template-surat' => 'Kelola template surat keluar (jenis, file DOC, dan form variabel yang dapat diganti).',
        'user-delegation' => 'Atur delegasi pelaksana harian (Plh) saat pejabat berhalangan.',
        'manual-book' => 'Panduan penggunaan aplikasi (manual book).',
        'users' => 'Kelola data pengguna, akun, dan peran yang dimiliki.',
        'activity-log' => 'Riwayat aktivitas pengguna terhadap data di aplikasi.',
        'permissions' => 'Daftar izin akses yang tersedia untuk peran pengguna.',
        'roles' => 'Kelola peran pengguna, izin, dan akses panelnya.',
    ];


    /**
     * Ikon unik per menu (path SVG outline 24x24). Saat sidebar diciutkan,
     * hanya ikon ini yang tampil sehingga setiap menu harus mudah dibedakan.
     */
    private const IKON = [
        'dashboard' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'kalender' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        'surat-masuk' => 'M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z',
        'surat-keluar' => 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5',
        'disposisi' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z',
        'nota-dinas' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
        'splaner' => 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z',
        'notulensi' => 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25',
        'arsip-digital' => 'M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z',
        'arsip' => 'm20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
        'buku-tamu' => 'M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z',
        'kode-masalah' => 'M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3ZM6 6h.008v.008H6V6Z',
        'tingkat-keamanan' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
        'kecepatan-naskah' => 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z',
        'jenis-naskah' => 'M6 6.878V6a2.25 2.25 0 0 1 2.25-2.25h7.5A2.25 2.25 0 0 1 18 6v.878m-12 0c.235-.083.487-.128.75-.128h10.5c.263 0 .515.045.75.128m-12 0A2.25 2.25 0 0 0 4.5 9v.878m13.5-3A2.25 2.25 0 0 1 19.5 9v.878m0 0a2.246 2.246 0 0 0-.75-.128H5.25c-.263 0-.515.045-.75.128m15 0A2.25 2.25 0 0 1 21 12v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6c0-.98.626-1.813 1.5-2.122',
        'klasifikasi-arsip' => 'M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z',
        'kategori-nota-dinas' => 'M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z',
        'status-surat' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        'template-surat' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'user-delegation' => 'M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5',
        'manual-book' => 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z',
        'users' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        'activity-log' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'permissions' => 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z',
        'roles' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'peran-izin' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75',
        'exception-log' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
    ];

    public static function icon(string $slug): string
    {
        return self::IKON[$slug] ?? 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5';
    }

    public static function info(string $key): string
    {
        return self::DESKRIPSI[$key] ?? '';
    }

    /**
     * @return array<string, array<int, array{label: string, description: string, url: string, active: bool}>>
     */
    public static function groups(string $panel): array
    {
        // Menu sidebar. "ACC Saya" sudah muncul di dock & dasbor, jadi tidak
        // diduplikasi di sini sebagai grup terpisah.
        $groups = [];

        foreach (config("panel.panels.{$panel}.resources", []) as $slug => $def) {
            if (($def['hidden_menu'] ?? false) === true) {
                continue;
            }

            $groups[$def['group'] ?? 'Lainnya'][] = [
                'label' => $def['title'],
                'icon' => self::icon($slug),
                'description' => self::info($slug),
                'url' => route("panel.{$panel}.resource.index", $slug),
                'active' => request()->routeIs("panel.{$panel}.resource.*")
                    && request()->route('resource') === $slug,
            ];
        }

        // Halaman khusus super admin yang tidak berasal dari config resource.
        if ($panel === 'superadmin') {
            $groups['Manajemen Sistem'][] = [
                'label' => 'Peran & Izin',
                'icon' => self::icon('peran-izin'),
                'description' => self::info('peran-izin'),
                'url' => route('panel.superadmin.peran.index'),
                'active' => request()->routeIs('panel.superadmin.peran.*'),
            ];
            $groups['Manajemen Sistem'][] = [
                'label' => 'Exception Log',
                'icon' => self::icon('exception-log'),
                'description' => self::info('exception-log'),
                'url' => route('panel.superadmin.exception'),
                'active' => request()->routeIs('panel.superadmin.exception'),
            ];
        }

        return $groups;
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    /**
     * Dock mobile: HANYA halaman yang boleh dibuka pengguna ini.
     *
     * Dulu daftarnya statis lima tautan, sehingga peran tanpa izin buku tamu
     * tetap melihatnya dan menekan tombol menuju 403.
     */
    public static function dock(string $panel): array
    {
        $user = auth()->user();

        $items = [
            [
                'label' => 'Dasbor',
                'icon' => self::icon('dashboard'),
                'url' => route("panel.{$panel}.dashboard"),
                'active' => request()->routeIs("panel.{$panel}.dashboard"),
            ],
            // Antrean "Menunggu ACC" tampil di dasbor, jadi tidak ada menu
            // terpisah; slot dock dipakai Kalender.
            [
                'label' => 'Kalender',
                'icon' => self::icon('kalender'),
                'url' => route("panel.{$panel}.kalender"),
                'active' => request()->routeIs("panel.{$panel}.kalender"),
            ],
        ];

        // Grup "Tugas Saya" sudah diwakili Dasbor/ACC/Kalender di atas.
        foreach (self::groups($panel) as $groupName => $entries) {
            if ($groupName === 'Tugas Saya') {
                continue;
            }

            foreach ($entries as $entry) {
                $items[] = $entry;
            }
        }

        // Buang tautan ganda (ACC Saya bisa muncul dari beberapa sumber).
        $unik = [];
        foreach ($items as $item) {
            $unik[$item['url']] = $item;
        }
        $items = array_values($unik);

        // Saring: hanya tautan yang perannya benar-benar boleh buka.
        // Halaman tetap panel (dasbor/ACC/kalender) selalu lolos; tautan
        // resource diperiksa izin view_any-nya memakai path relatif, bukan URL
        // absolut (APP_URL bisa berisi hostname tunnel yang berbeda).
        $tetap = [route("panel.{$panel}.dashboard"), route("panel.{$panel}.acc-saya"), route("panel.{$panel}.kalender")];

        $items = array_values(array_filter($items, function (array $item) use ($panel, $tetap): bool {
            if (in_array($item['url'], $tetap, true)) {
                return true;
            }

            $path = trim(parse_url($item['url'], PHP_URL_PATH) ?? '', '/');
            $segmen = explode('/', $path);
            $slug = end($segmen) ?: '';

            // /{panel}/{slug}
            $def = config("panel.panels.{$panel}.resources.{$slug}");

            if ($def === null) {
                return true;
            }

            $izin = 'view_any_'.($def['permission'] ?? $slug);

            return auth()->check() && auth()->user()->can($izin);
        }));

        $items = array_map(function (array $i) {
            $i['icon'] = $i['icon'] ?? self::icon(strtolower(str_replace(' ', '-', $i['label'])));

            return $i;
        }, $items);

        return array_slice($items, 0, 5);
    }
}
