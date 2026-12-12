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
     * @return array<string, array<int, array{label: string, url: string, active: bool}>>
     */
    public static function groups(string $panel): array
    {
        // Menu sidebar. "ACC Saya" sudah muncul di dock & dasbor, jadi tidak
        // diduplikasi di sini sebagai grup terpisah.
        $groups = [];

        foreach (config("panel.panels.{$panel}.resources", []) as $slug => $def) {
            $groups[$def['group'] ?? 'Lainnya'][] = [
                'label' => $def['title'],
                'url' => route("panel.{$panel}.resource.index", $slug),
                'active' => request()->routeIs("panel.{$panel}.resource.*")
                    && request()->route('resource') === $slug,
            ];
        }

        // Halaman khusus super admin yang tidak berasal dari config resource.
        if ($panel === 'superadmin') {
            $groups['Manajemen Sistem'][] = [
                'label' => 'Peran & Izin',
                'url' => route('panel.superadmin.peran.index'),
                'active' => request()->routeIs('panel.superadmin.peran.*'),
            ];
            $groups['Manajemen Sistem'][] = [
                'label' => 'Exception Log',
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
                'url' => route("panel.{$panel}.dashboard"),
                'active' => request()->routeIs("panel.{$panel}.dashboard"),
            ],
            // Antrean "Menunggu ACC" tampil di dasbor, jadi tidak ada menu
            // terpisah; slot dock dipakai Kalender.
            [
                'label' => 'Kalender',
                'url' => route("panel.{$panel}.kalender"),
                'active' => request()->routeIs("panel.{$panel}.kalender"),
            ],
            [
                'label' => 'Kalender',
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

        // Ikon untuk dock mobile: huruf/emoji ringan, tidak butuh aset tambahan.
        $ikon = [
            'Dasbor' => '◫', 'ACC Saya' => '✓', 'Kalender' => '▤',
            'Surat Masuk' => '⇩', 'Surat Keluar' => '⇧', 'Disposisi' => '↪',
            'Nota Dinas' => '✉', 'Agenda' => '▤', 'Notulensi' => '✎',
            'Arsip Digital' => '⊞', 'Buku Tamu' => '☺',
        ];

        $items = array_map(function (array $i) use ($ikon) {
            $i['icon'] = $ikon[$i['label']] ?? '•';

            return $i;
        }, $items);

        return array_slice($items, 0, 5);
    }
}
