<?php

namespace App\Services;

use App\Models\Disposisi;
use App\Models\Notulensi;
use App\Models\Splaner;
use App\Models\SuratKeluar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    /**
     * Generate PDF for Surat Keluar
     */
    public static function printSuratKeluar(SuratKeluar $surat)
    {
        try {
            $logoPath = null;
            if ($surat->template && $surat->template->logo_surat) {
                $logoPath = $surat->template->logo_surat;
            } else {
                $logoPath = SettingsService::get('logo_light');
            }

            $logoBase64 = self::getImageBase64($logoPath);

            $pdf = Pdf::loadView('pdf.surat-keluar', [
                'surat' => $surat,
                'company' => [
                    'name' => SettingsService::getCompanyName(),
                    'address' => SettingsService::get('company_address'),
                    'phone' => SettingsService::get('company_phone'),
                    'email' => SettingsService::get('company_email'),
                    'logo' => $logoBase64,
                ],
            ]);

            $pdf->setPaper('a4', 'portrait');

            $filename = 'Surat-Keluar-'.str_replace(['/', '\\'], '-', $surat->nomor_surat).'.pdf';

            return $pdf->stream($filename);
        } catch (\Exception $e) {
            Log::error('PDF Generation Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Never echo the exception text back to the caller: it can carry
            // template paths, DB details and library internals.
            abort(500, 'Gagal membuat dokumen PDF.');
        }
    }

    /**
     * Generate PDF for Disposisi
     */
    public static function printDisposisi(Disposisi $disposisi)
    {
        $pdf = Pdf::loadView('pdf.disposisi', [
            'disposisi' => $disposisi,
            'company' => [
                'name' => SettingsService::getCompanyName(),
                'address' => SettingsService::get('company_address'),
                'phone' => SettingsService::get('company_phone'),
                'email' => SettingsService::get('company_email'),
                'logo' => self::getLogoBase64(),
            ],
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Disposisi-'.$disposisi->id.'.pdf');
    }

    /**
     * Generate PDF for Splaner Report (All Upcoming)
     */
    public static function printSplanerReport()
    {
        $agendas = Splaner::where('start_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->get();

        $pdf = Pdf::loadView('pdf.splaner-report', [
            'agendas' => $agendas,
            'company' => [
                'name' => SettingsService::getCompanyName(),
                'address' => SettingsService::get('company_address'),
                'logo' => self::getLogoBase64(),
            ],
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Report-Agenda-'.date('Ymd').'.pdf');
    }

    /**
     * Generate PDF for Notulensi
     */
    public static function printNotulensi(Notulensi $notulensi)
    {
        $pdf = Pdf::loadView('pdf.notulensi', [
            'notulensi' => $notulensi,
            'company' => [
                'name' => SettingsService::getCompanyName(),
                'address' => SettingsService::get('company_address'),
                'phone' => SettingsService::get('company_phone'),
                'email' => SettingsService::get('company_email'),
                'logo' => self::getLogoBase64(),
            ],
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Notulensi-'.$notulensi->tanggal->format('Ymd').'.pdf');
    }

    /**
     * Helper to get logo as base64 for PDF
     * DomPDF sometimes struggles with obscure paths, base64 is safer
     */
    /**
     * Helper to get image as base64 for PDF
     */
    protected static function getImageBase64(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $type = pathinfo($path, PATHINFO_EXTENSION);
        $data = Storage::disk('public')->get($path);

        return 'data:image/'.$type.';base64,'.base64_encode($data);
    }
}
