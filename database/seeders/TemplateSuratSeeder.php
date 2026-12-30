<?php

namespace Database\Seeders;

use App\Models\TemplateSurat;
use App\Services\FileEncryptionService;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class TemplateSuratSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['name' => 'Template Undangan', 'kategori' => 'undangan', 'judul' => 'UNDANGAN',
                'fields' => "nama_acara|Nama Acara\nhari_tanggal|Hari / Tanggal\nwaktu|Waktu\ntempat|Tempat Acara"],
            ['name' => 'Template Pemberitahuan', 'kategori' => 'pemberitahuan', 'judul' => 'PEMBERITAHUAN',
                'fields' => "isi_pemberitahuan|Isi Pemberitahuan\nmulai_berlaku|Mulai Berlaku"],
            ['name' => 'Template Permohonan', 'kategori' => 'permohonan', 'judul' => 'SURAT PERMOHONAN',
                'fields' => "hal_yang_dimohon|Hal yang Dimohon\nlampiran|Lampiran"],
            ['name' => 'Template Penawaran', 'kategori' => 'penawaran', 'judul' => 'SURAT PENAWARAN',
                'fields' => "nama_barang_jasa|Nama Barang / Jasa\nharga_penawaran|Harga Penawaran\nmasa_berlaku|Masa Berlaku Penawaran"],
            ['name' => 'Template Tagihan', 'kategori' => 'tagihan', 'judul' => 'SURAT TAGIHAN',
                'fields' => "nomor_tagihan|Nomor Tagihan\njumlah_tagihan|Jumlah Tagihan\njatuh_tempo|Jatuh Tempo"],
            ['name' => 'Template Teguran', 'kategori' => 'teguran', 'judul' => 'SURAT TEGURAN',
                'fields' => "pelanggaran|Pelanggaran / Kekurangan\nbatas_perbaikan|Batas Waktu Perbaikan"],
            ['name' => 'Template Kuasa', 'kategori' => 'kuasa', 'judul' => 'SURAT KUASA',
                'fields' => "pemberi_kuasa|Pemberi Kuasa\npenerima_kuasa|Penerima Kuasa\nkewenangan|Kewenangan yang Dikuasakan"],
            ['name' => 'Template Perjanjian Kerja Sama', 'kategori' => 'perjanjian-kerja-sama', 'judul' => 'PERJANJIAN KERJA SAMA',
                'fields' => "pihak_pertama|Pihak Pertama\npihak_kedua|Pihak Kedua\nruang_lingkup|Ruang Lingkup\njangka_waktu|Jangka Waktu"],
        ];

        foreach ($templates as $t) {
            $fieldLines = array_values(array_filter(array_map('trim', explode("\n", $t['fields']))));
            $detailHtml = '';
            $docFields = [];

            foreach ($fieldLines as $line) {
                [$key, $label] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
                $label = $label ?: ucwords(str_replace('_', ' ', $key));
                $detailHtml .= '<p><strong>'.$this->esc($label).':</strong> ['.$this->esc($key).']</p>';
                $docFields[] = [$label, '['.$key.']'];
            }

            $content = '<div style="font-family: Arial, sans-serif; line-height: 1.6;">'
                .'<h3 style="text-align:center;text-transform:uppercase;">'.$this->esc($t['judul']).'</h3>'
                .'<p style="text-align:center;">Nomor: [nomor_surat]</p>'
                .'<p>Yth. [tujuan]<br>di Tempat</p><p>Dengan hormat,</p>'
                .'<p>[isi_surat]</p>'.$detailHtml
                .'<p>Demikian surat ini kami sampaikan untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.</p>'
                .'<p style="text-align:right;">Tanggal: [tanggal]</p>'
                .'<p style="text-align:right;">Hormat kami,<br><br><br><strong>[penandatangan]</strong></p>'
                .'</div>';

            $file = $this->buatDocxResmi($t['judul'], $docFields);

            $stored = FileEncryptionService::store($file, 'template-surat');
            $tmpPath = $file->getRealPath();

            $size = Storage::exists($stored['path']) ? Storage::size($stored['path']) : null;
            $hash = Storage::exists($stored['path']) ? hash('sha256', Storage::get($stored['path'])) : null;

            TemplateSurat::updateOrCreate(
                ['name' => $t['name']],
                [
                    'kategori' => $t['kategori'],
                    'description' => 'Template resmi '.$t['judul'],
                    'fields' => $t['fields'],
                    'content' => $content,
                    'file_path' => $stored['path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $size,
                    'file_size_asli' => $stored['original_size'],
                    'file_hash' => $hash,
                    'aktif' => true,
                ]
            );

            if ($tmpPath && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }

        foreach (['Surat Himbauan' => 'pemberitahuan', 'Surat Dinas Umum' => 'pemberitahuan'] as $nama => $kat) {
            $old = TemplateSurat::where('name', $nama)->first();
            if ($old && empty($old->kategori)) {
                $old->update(['kategori' => $kat, 'aktif' => true]);
            }
        }
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function wPara(string $text, bool $bold = false, string $align = 'left', int $size = 24, bool $underline = false, bool $borderBottom = false): string
    {
        $rPr = '<w:rPr>'.($bold ? '<w:b/>' : '').($underline ? '<w:u w:val="single"/>' : '')
            .'<w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/></w:rPr>';
        $pPr = '<w:pPr><w:spacing w:after="120"/>'.($borderBottom ? '<w:pBdr><w:bottom w:val="single" w:sz="12" w:space="4" w:color="000000"/></w:pBdr>' : '')
            .'<w:jc w:val="'.$align.'"/></w:pPr>';

        return '<w:p>'.$pPr.'<w:r>'.$rPr.'<w:t xml:space="preserve">'.$this->esc($text).'</w:t></w:r></w:p>';
    }

    /**
     * Buat file DOCX resmi (kop surat + format surat dinas).
     *
     * @param  array<int, array{0:string,1:string}>  $fields
     */
    private function buatDocxResmi(string $judul, array $fields): UploadedFile
    {
        $instansi = SettingsService::getCompanyName() ?: 'NAMA INSTANSI';
        $alamat = (string) SettingsService::get('company_address', '');
        $telp = (string) SettingsService::get('company_phone', '');
        $email = (string) SettingsService::get('company_email', '');
        $kontak = trim($alamat.($telp ? ' · Telp. '.$telp : '').($email ? ' · '.$email : ''));

        $body = '';
        $body .= $this->wPara(strtoupper($instansi), true, 'center', 32);
        if ($kontak !== '') {
            $body .= $this->wPara($kontak, false, 'center', 20);
        }
        $body .= $this->wPara('', false, 'center', 12, false, true);
        $body .= $this->wPara('', false, 'left', 16);
        $body .= $this->wPara($judul, true, 'center', 28, true);
        $body .= $this->wPara('Nomor: [nomor_surat]', false, 'center', 24);
        $body .= $this->wPara('', false, 'left', 16);
        $body .= $this->wPara('Sifat: [sifat]', false, 'left', 24);
        $body .= $this->wPara('Lampiran: -', false, 'left', 24);
        $body .= $this->wPara('Perihal: [perihal]', false, 'left', 24);
        $body .= $this->wPara('', false, 'left', 16);
        $body .= $this->wPara('Kepada Yth.', false, 'left', 24);
        $body .= $this->wPara('[tujuan]', true, 'left', 24);
        $body .= $this->wPara('di Tempat', false, 'left', 24);
        $body .= $this->wPara('', false, 'left', 16);
        $body .= $this->wPara('Dengan hormat,', false, 'left', 24);
        $body .= $this->wPara('[isi_surat]', false, 'left', 24);

        foreach ($fields as [$label, $placeholder]) {
            $body .= $this->wPara($label.': '.$placeholder, false, 'left', 24);
        }

        $body .= $this->wPara('Demikian surat ini kami sampaikan untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.', false, 'left', 24);
        $body .= $this->wPara('', false, 'left', 16);
        $body .= $this->wPara('Tanggal: [tanggal]', false, 'right', 24);
        $body .= $this->wPara('Hormat kami,', false, 'right', 24);
        $body .= $this->wPara('', false, 'right', 24);
        $body .= $this->wPara('', false, 'right', 24);
        $body .= $this->wPara('[penandatangan]', true, 'right', 24);

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$body
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1417"/></w:sectPr>'
            .'</w:body></w:document>';

        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');
        $zip->addFromString('word/document.xml', $document);
        $zip->close();

        $slug = str_replace(' ', '_', strtolower($judul));
        $nama = 'Template_'.$slug.'.docx';

        return new UploadedFile(
            $tmp,
            $nama,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }
}
