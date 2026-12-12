<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (App\Models\Arsip::where("nomor_arsip","like","UAT-RET%")->get() as $a) {
    echo $a->nomor_arsip, " fase=", $a->fase_retensi, "\n";
}
