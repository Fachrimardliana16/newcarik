<?php
require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
require "database/seeders/PermissionSeeder.php";
Database\Seeders\PermissionSeeder::assignToRoles();
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
$u = App\Models\User::where("username","staf1")->first();
$u->unsetRelation("roles");
echo "staf1 total: ", $u->getAllPermissions()->count(), "\n";
foreach (["view_arsip","create_arsip","delete_arsip","update_arsip"] as $p)
  echo "  $p: ", var_export($u->can($p), true), "\n";
$r = Spatie\Permission\Models\Role::where("name","staff")->first();
echo "role staff izin: ", $r->permissions()->count(), "\n";
