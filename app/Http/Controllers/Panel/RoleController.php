<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Matriks peran × izin (halaman super admin).
 *
 * Menulis ke tabel role_has_permissions langsung lewat Spatie API, lalu
 * membuang cache izin supaya perubahan langsung berlaku di request berikutnya.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->hasRole('super_admin'), 403);

        $roles = Role::query()->orderBy('name')->get();

        // Izin dikelompokkan per subjek supaya matriksnya terbaca.
        $permissions = Permission::query()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $p) => $this->groupOf($p->name));

        return view('panel.superadmin.peran', [
            'panel' => request()->attributes->get('carik.panel', 'superadmin'),
            'roles' => $roles,
            'permissions' => $permissions,
            'assigned' => DB::table('role_has_permissions')
                ->get()
                ->groupBy('role_id')
                ->map(fn ($rows) => $rows->pluck('permission_id')->all()),
        ]);
    }

    public function edit(Role $role): View
    {
        abort_unless(request()->user()->hasRole('super_admin'), 403);

        $permissions = Permission::query()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $p) => $this->groupOf($p->name));

        return view('panel.superadmin.peran-edit', [
            'panel' => 'superadmin',
            'role' => $role,
            'permissions' => $permissions,
            'totalIzin' => Permission::count(),
            'assigned' => DB::table('role_has_permissions')
                ->get()
                ->groupBy('role_id')
                ->map(fn ($rows) => $rows->pluck('permission_id')->all()),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        $ids = collect($request->input('permissions', []))->map(fn ($v) => (int) $v)->all();

        $role->syncPermissions(Permission::whereIn('id', $ids)->get());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('status', "Izin peran {$role->name} diperbarui.");
    }

    /**
     * Panel yang boleh dibuka tiap peran (kolom panel_access).
     */
    public function panels(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        $panels = collect($request->input('panels', []))
            ->intersect(['superadmin', 'admin', 'app'])
            ->values()
            ->all();

        $role->update(['panel_access' => $panels]);

        return back()->with('status', "Akses panel peran {$role->name} diperbarui.");
    }

    private function groupOf(string $name): string
    {
        $subject = preg_replace('/^(view_any|view|create|update|restore_any|restore|replicate|reorder|delete_any|delete|force_delete_any|force_delete)_/', '', $name);

        return $subject !== $name ? $subject : 'lainnya';
    }
}
