<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$a = App\Models\Arsip::where("nomor_arsip","ARS/UAT/001")->first();
if (!$a) { echo "TIDAK ADA"; exit; }
foreach (["fase","tahun_aktif_terakhir","faseRetensi"] as $m) {
    if (method_exists($a, $m)) { echo $m, "=", json_encode($a->$m()), "\n"; }
}
echo "status_arsip=", $a->status_arsip, "\n";
echo "retensi_aktif_klasifikasi=", $a->klasifikasiArsip->retensi_aktif ?? "-", "\n";
