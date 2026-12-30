<?php

namespace App\Http\Controllers;

use App\Models\Splaner;
use Illuminate\View\View;

/**
 * Halaman publik agenda yang dibagikan lewat signed URL.
 * Tanpa login, tetapi URL hanya valid bila membawa signature yang sah.
 */
class PublicAgendaController extends Controller
{
    public function show(Splaner $splaner): View
    {
        return view('agenda-publik', [
            'agenda' => $splaner,
        ]);
    }
}
