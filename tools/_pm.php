<?php
require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$u = App\Models\User::where("username","admin")->first(); auth()->login($u);
request()->attributes->set("carik.panel","admin");
foreach (App\Support\PanelMenu::groups("admin") as $g => $items) {
  echo "  [$g] ";
  foreach ($items as $i) echo $i["label"], " ";
  echo "\n";
}
echo "dock admin: ";
foreach (App\Support\PanelMenu::dock("admin") as $d) echo $d["label"], " ";
echo "\n";
