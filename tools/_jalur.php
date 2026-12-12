<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$out = [];
foreach (["staf1","kasubbag1","kabag1"] as $un) {
  $u = App\Models\User::where("username",$un)->first();
  $out[$un] = array_map(fn($x)=>$x["jabatan"].":".$x["nama"], App\Support\RantaiPersetujuan::jalurUntuk($u));
}
$staf = App\Models\User::where("username","staf1")->first();
$dir  = App\Models\User::where("username","dirut")->first();
$kab  = App\Models\User::where("username","kabag1")->first();
$ksb  = App\Models\User::where("username","kasubbag1")->first();
$out["_staf_ke_direktur"] = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$dir);
$out["_staf_ke_kasubbag"] = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$ksb);
$out["_staf_ke_kabag"]    = App\Support\RantaiPersetujuan::bolehKirimKe($staf,$kab);
$out["_pilihan_penerima_staf"] = array_column(App\Support\RantaiPersetujuan::pilihanPenerima($staf), "nama");
echo json_encode($out);
