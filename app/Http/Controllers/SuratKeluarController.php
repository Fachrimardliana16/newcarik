<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Services\PdfService;

class SuratKeluarController extends Controller
{
    public function print(SuratKeluar $record)
    {
        return PdfService::printSuratKeluar($record);
    }
}
