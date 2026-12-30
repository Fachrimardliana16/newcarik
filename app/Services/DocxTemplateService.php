<?php

namespace App\Services;

/**
 * Mail-merge sederhana untuk template DOCX: mengganti token [key] di dalam
 * word/document.xml, header, dan footer, lalu menghasilkan DOCX baru.
 */
class DocxTemplateService
{
    /**
     * @param  array<string, string>  $replacements  pasangan token (tanpa kurung siku) => nilai
     */
    public static function merge(string $docxBytes, array $replacements): ?string
    {
        if ($docxBytes === '' || ! str_starts_with($docxBytes, 'PK')) {
            return null;
        }

        $tmpDir = sys_get_temp_dir().'/carik-docx-'.bin2hex(random_bytes(6));
        @mkdir($tmpDir, 0700, true);

        $src = $tmpDir.'/src.docx';
        $dst = $tmpDir.'/out.docx';
        file_put_contents($src, $docxBytes);

        $zip = new \ZipArchive;

        if ($zip->open($src) !== true) {
            @unlink($src);
            @rmdir($tmpDir);

            return null;
        }

        try {
            if (! @copy($src, $dst)) {
                return null;
            }

            $out = new \ZipArchive;

            if ($out->open($dst, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return null;
            }

            $map = [];
            foreach ($replacements as $key => $value) {
                $safe = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $map['['.$key.']'] = $safe;
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $content = $zip->getFromIndex($i);

                if ($content !== false && self::isTextPart($name)) {
                    $content = strtr($content, $map);
                    $out->addFromString($name, $content);
                }
            }

            $out->close();
            $result = file_get_contents($dst);

            return $result === false ? null : $result;
        } finally {
            $zip->close();
            @unlink($src);
            @unlink($dst);
            @rmdir($tmpDir);
        }
    }

    private static function isTextPart(string $name): bool
    {
        return (bool) preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name);
    }

    /**
     * Ubah DOCX menjadi HTML sederhana (paragraf + teks) untuk pratinjau.
     */
    public static function toHtml(string $docxBytes): ?string
    {
        if ($docxBytes === '' || ! str_starts_with($docxBytes, 'PK')) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'docxprev');
        if ($tmp === false) {
            return null;
        }

        file_put_contents($tmp, $docxBytes);
        $zip = new \ZipArchive;
        $ok = $zip->open($tmp) === true;
        $xml = $ok ? $zip->getFromName('word/document.xml') : false;
        if ($ok) {
            $zip->close();
        }
        @unlink($tmp);

        if (! is_string($xml) || $xml === '') {
            return null;
        }

        $xml = str_replace(
            ['</w:p>', '<w:br/>', '<w:br />', '<w:tab/>', '</w:tc>', '</w:tr>'],
            ["\n", "\n", "\n", "\t", ' | ', "\n"],
            $xml
        );
        $teks = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        // Normalisasi baris baru Windows/Mac.
        $teks = str_replace(chr(13), '', $teks);

        $html = '';
        $panjang = 0;
        foreach (explode("\n", $teks) as $baris) {
            $baris = trim(preg_replace('/[ \t]+/', ' ', $baris) ?? '');
            if ($baris === '') {
                continue;
            }
            $html .= '<p>'.e($baris).'</p>';
            $panjang += mb_strlen($baris);
            if ($panjang > 200000) {
                break;
            }
        }

        return $html === '' ? null : $html;
    }
}
