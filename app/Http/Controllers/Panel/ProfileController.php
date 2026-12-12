<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Profil pengguna: ubah data diri dan kata sandi sendiri.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('panel.profil', [
            'panel' => $request->attributes->get('carik.panel', 'app'),
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($data);

        return back()->with('status', 'Profil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'password_lama' => 'kata sandi lama',
            'password' => 'kata sandi baru',
        ]);

        $request->user()->update(['password' => Hash::make($request->string('password'))]);

        return back()->with('status', 'Kata sandi berhasil diubah.');
    }
}
