<?php
require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (["skema_klasifikasis","kode_fungsis","jenis_naskahs","tingkat_keamanans","kecepatans"] as $t)
  echo str_pad($t,24), Schema::hasTable($t) ? "ADA" : "tidak ada", "\n";
echo "\ntabel master yang ada: ";
foreach (DB::select("select name from sqlite_master where type='table' and name like '%kategori%' or name like '%klasifikasi%'") as $x) echo $x->name, " ";
