<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Services\PdfService;
use Illuminate\Http\Request;

class SuratKeluarController extends Controller
{
    public function print(Request $request, SuratKeluar $record)
    {
        // Cetak memuat isi surat secara utuh: hanya boleh oleh pihak yang
        // berhak melihat naskah ini (pemilik, tujuan, penandatangan, penerima
        // disposisi, tembusan, atau pejabat berwenang sesuai SKKAD).
        $this->authorize('view', $record);

        return PdfService::printSuratKeluar($record);
    }
}
