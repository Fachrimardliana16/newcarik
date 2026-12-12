<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\DigitalSignatureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 0. Cleanup existing data (Optional but follows "hapus semua")
        // Note: Be careful with foreign keys
        Schema::disableForeignKeyConstraints();
        DB::table('model_has_roles')->delete();
        DB::table('model_has_permissions')->delete();
        DB::table('role_has_permissions')->delete();
        DB::table('users')->delete();
        DB::table('roles')->delete();
        Schema::enableForeignKeyConstraints();

        // 1. Setup Roles
        // Roles are created by PermissionSeeder::ensureRoles(). Reusing them
        // here rather than Role::create() means a role renamed in one place is
        // renamed everywhere, and seeding UserSeeder on its own still works.
        PermissionSeeder::ensureRoles();

        $roleSuperAdmin = Role::where('name', 'super_admin')->first();
        $roleAdmin = Role::where('name', 'admin')->first();
        $roleKabag = Role::where('name', 'kepala_bagian')->first();
        $roleKasubbag = Role::where('name', 'kepala_sub_bagian')->first();
        $roleStaff = Role::where('name', 'staff')->first();
        $roleDirektur = Role::where('name', 'direktur')->first();

        $password = Hash::make('password');

        // 2. Seed Super Admin
        $this->createUser('Super Admin', 'superadmin', 'superadmin@mail.com', 'super_admin', $password);

        // 3. Seed Admin Role Users
        $this->createUser('Admin', 'admin', 'admin@mail.com', 'admin', $password);
        $this->createUser('Sekretaris', 'sekretaris', 'sekretaris@mail.com', 'admin', $password);
        $this->createUser('Direktur Utama', 'dirut', 'dirut@mail.com', 'direktur', $password);

        // 4. Seed Kepala Bagian (4 users)
        for ($i = 1; $i <= 4; $i++) {
            $this->createUser("Kepala Bagian $i", "kabag$i", "kabag$i@mail.com", 'kepala_bagian', $password);
        }

        // 5. Seed Kepala Sub Bagian (4 users)
        for ($i = 1; $i <= 4; $i++) {
            $this->createUser("Kepala Sub Bagian $i", "kasubbag$i", "kasubbag$i@mail.com", 'kepala_sub_bagian', $password);
        }

        // 6. Seed Staff (4 users). Staff need a unit for the disposition routing
        //    rules to keep them inside their own sub-department; without one they
        //    fall back to the permissive route list.
        for ($i = 1; $i <= 4; $i++) {
            $this->createUser("Staf $i", "staff$i", "staff$i@mail.com", 'staff', $password);
        }

        // 5b. Seed branch staff. A branch is peer-rank with a sub-department but
        //     reports to the director, so its head uses the same
        //     kepala_sub_bagian role; UnitSeeder attaches them to a
        //     Unit::TYPE_UNIT_CABANG node whose parent is Direksi.
        for ($i = 5; $i <= 6; $i++) {
            $this->createUser("Kepala Sub Bagian Cabang $i", "kasubbag$i", "kasubbag$i@mail.com", 'kepala_sub_bagian', $password);
        }

        for ($i = 5; $i <= 6; $i++) {
            $this->createUser("Staf Cabang $i", "staff$i", "staff$i@mail.com", 'staff', $password);
        }

        // 6. Assign Permissions to Roles
        // Ensure permissions exist in case shield hasn't run yet (but it should)
        $permissions = Permission::all();

        if ($permissions->count() > 0) {
            $roleSuperAdmin->syncPermissions($permissions);
            $roleAdmin->syncPermissions($permissions);
            $roleKabag->syncPermissions($permissions);
            $roleKasubbag->syncPermissions($permissions);
            $roleStaff->syncPermissions($permissions);
            $roleDirektur->syncPermissions($permissions);
        }

        // Staff were already created above ("Staf $i" / staff$i). This second
        // pass re-created the same emails, which blew up on the users.email
        // unique index and left every test that seeds users failing. Dropped.
    }

    private function createUser($name, $username, $email, $roleName, $password)
    {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($roleName);

        // Generate Keys specifically for Leaders for Digital Signature
        if (str_contains(strtolower($roleName), 'admin') || str_contains(strtolower($roleName), 'kepala')) {
            DigitalSignatureService::generateKeyPair($user);
        }

        return $user;
    }
}
