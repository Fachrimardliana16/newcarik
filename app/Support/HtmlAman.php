<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Pembersih HTML (allowlist) untuk konten kaya yang disimpan pengguna
 * (manual book, isi notulensi, badan surat template) agar tidak menjadi
 * stored XSS ketika dirender dengan {!! !!}.
 */
class HtmlAman
{
    private const TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tfoot',
        'tr', 'td', 'th', 'a', 'div', 'span', 'blockquote', 'hr', 'pre', 'code', 'img',
    ];

    private const ATTRS = ['href', 'src', 'alt', 'title', 'colspan', 'rowspan', 'target', 'rel', 'width', 'height'];

    public static function bersihkan(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $sebelumnya = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__carik_root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $xpath = new DOMXPath($dom);

        foreach (iterator_to_array($xpath->query(
            '//script|//style|//iframe|//object|//embed|//form|//input|//button|//select|//textarea|//meta|//link|//svg|//math'
        )) as $node) {
            $node->parentNode?->removeChild($node);
        }

        foreach (iterator_to_array($dom->getElementsByTagName('*')) as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($el->nodeName);

            if ($tag === 'div' && $el->getAttribute('id') === '__carik_root') {
                continue;
            }

            if (! in_array($tag, self::TAGS, true)) {
                // Tag tidak dikenal: pertahankan teks anaknya, buang elemennya.
                while ($el->firstChild) {
                    $el->parentNode?->insertBefore($el->firstChild, $el);
                }
                $el->parentNode?->removeChild($el);

                continue;
            }

            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = trim($attr->nodeValue);

                if (str_starts_with($name, 'on') || ! in_array($name, self::ATTRS, true)) {
                    $el->removeAttribute($attr->nodeName);

                    continue;
                }

                if (in_array($name, ['href', 'src'], true) && ! self::urlAman($value, $name === 'src')) {
                    $el->removeAttribute($attr->nodeName);
                }
            }

            if ($tag === 'a') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $root = $dom->getElementById('__carik_root');

        if (! $root) {
            return '';
        }

        $hasil = '';
        foreach ($root->childNodes as $child) {
            $hasil .= $dom->saveHTML($child);
        }

        return $hasil;
    }

    private static function urlAman(string $url, bool $untukGambar): bool
    {
        if ($url === '') {
            return false;
        }

        if ($untukGambar && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $url)) {
            return true;
        }

        if (preg_match('#^(https?:|mailto:|tel:|\#|/)#i', $url)) {
            return true;
        }

        // Path relatif tanpa skema (mis. "dokumen/file.pdf").
        return ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) && ! str_starts_with($url, '//');
    }
}
