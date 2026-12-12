<?php
require "vendor/autoload.php";
try {
  $app = require "bootstrap/app.php";
  $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  echo "boot OK\n";
} catch (Throwable $e) {
  echo get_class($e), ": ", $e->getMessage(), "\n", $e->getFile(), ":", $e->getLine(), "\n";
  $t = $e->getTrace(); foreach (array_slice($t,0,6) as $x) echo "  ", $x["file"] ?? "-", ":", $x["line"] ?? "-", " ", $x["function"] ?? "", "\n";
}
