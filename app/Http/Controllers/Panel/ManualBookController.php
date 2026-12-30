<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ManualBook;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManualBookController extends Controller
{
    public function index(Request $request): View
    {
        return view('panel.manual-book', [
            'panel' => $request->attributes->get('carik.panel', 'app'),
            'books' => ManualBook::where('is_active', true)->orderBy('order')->orderBy('title')->get(),
        ]);
    }
}
