<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Surat Keluar - {{ $surat->nomor_surat }}</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; }
        .content { margin-top: 20px; }
        .meta-table td { vertical-align: top; padding: 2px 0; }
        .signature { margin-top: 50px; float: right; width: 40%; text-align: center; }
        .qr-code { margin-top: 10px; }
        .qr-code svg { width: 100px; height: 100px; }
    </style>
</head>
<body>

    @if($surat->tampilkan_header)
        @if($surat->template && $surat->template->kop_surat)
            <div style="margin-bottom: 20px;">
                {!! \App\Support\HtmlAman::bersihkan($surat->template->kop_surat) !!}
            </div>
        @else
            {{-- Default Kop uses $company['logo'] which is now dynamic from PdfService --}}
            @include('pdf.kop-surat')
        @endif
    @endif

    {{-- Removed Date from here --}}

    <style>
        .meta-table td { vertical-align: top; padding: 0; line-height: 1.2; } /* Compact spacing */
    </style>

    <table class="meta-table" width="100%">
        <tr>
            <td width="15%">Nomor</td>
            <td width="2%">:</td>
            <td>{{ $surat->nomor_surat }}</td>
        </tr>
        <tr>
            <td>Sifat</td>
            <td>:</td>
            <td>{{ $surat->sifat }}</td>
        </tr>
        <tr>
            <td>Lampiran</td>
            <td>:</td>
            <td>-</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td style="font-weight: bold;">{{ $surat->perihal }}</td>
        </tr>
    </table>

    {{-- Recipient: Right side (approx 55% offset) but Left Aligned text --}}
    <table width="100%" style="margin-top: 20px;">
        <tr>
            <td width="55%"></td>
            <td width="45%" style="text-align: left; vertical-align: top;">
                Kepada Yth.<br>
                <strong>{{ $surat->tujuan }}</strong><br>
                di Tempat
            </td>
        </tr>
    </table>

    <div class="content">
        {!! \App\Support\HtmlAman::bersihkan(mb_convert_encoding($surat->isi_surat ?? '', 'UTF-8', 'UTF-8')) !!}
    </div>

    <div class="signature">
        <p style="margin-bottom: 5px;">{{ $surat->tanggal_surat->isoFormat('D MMMM Y') }}</p>
        <p>Hormat Kami,<br>
        {{ $surat->penandatangan->name ?? 'Pejabat Berwenang' }}</p>

        @if($surat->qr_code && $surat->status == 'Selesai')
            <div class="qr-code">
                @php
                    try {
                        $validationUrl = \App\Services\QrCodeService::getValidationUrl($surat->qr_code);
                        // Generate branded QR as Base64
                        $qrcode = \App\Services\QrCodeService::generate($validationUrl, null, true);
                    } catch (\Exception $e) {
                        $qrcode = null;
                    }
                @endphp
                @if($qrcode)
                    {{-- QR Code is already generated with logo by QrCodeService (SVG Injection) --}}
                    <img src="{{ $qrcode }}" alt="QR Code" style="width: 100px; height: 100px;">
                @endif
            </div>
            <div style="font-size: 9px; margin-top: 5px;">Dokumen ini ditandatangani secara elektronik</div>
        @else
            <br><br><br><br>
        @endif

        <p style="font-weight: bold; margin-top: 10px;">{{ $surat->penandatangan->name ?? '.........................' }}</p>
    </div>

</body>
</html>
