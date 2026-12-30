<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login dengan username (bukan email), sama seperti perilaku lama.
 *
 * Pembatasan percobaan tetap: 5x per menit per username+IP, dan pesan gagal
 * tidak membocorkan apakah username-nya ada.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.mb_strtolower($credentials['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '
                    .RateLimiter::availableIn($key).' detik.',
            ]);
        }

        RateLimiter::hit($key, 60);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        $dashboard = route('panel.'.$user->homePanel().'.dashboard');
        $intended = $request->session()->pull('url.intended');

        return redirect()->to($this->allowedIntended($intended) ? $intended : $dashboard);
    }

    /**
     * Hanya terima tujuan yang benar-benar halaman di dalam panel. Tamu yang
     * membuka URL panel tanpa login (mis. /app/login yang tidak ada) sempat
     * menyimpan URL itu sebagai intended, lalu setelah login diarahkan ke 404.
     */
    private function allowedIntended(?string $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if ($host !== null && $host !== request()->getHost()) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH) ?? '/';

        if (! preg_match('#^/(app|admin|superadmin)(/|$)#', $path)) {
            return false;
        }

        return ! preg_match('#^/(app|admin|superadmin)/login$#', $path);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
