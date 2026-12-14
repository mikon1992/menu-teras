<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';
use App\Services\QrCodeEncoder;
$gen = Closure::bind(fn (int $n) => QrCodeEncoder::errorCorrectPolynomial($n), null, QrCodeEncoder::class);
$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
$g = $gen(10);
$data = array_merge(range(1, 16), array_fill(0, 10, 0));
echo 'input len ', count($data), PHP_EOL;
$r = $mod($data, $g);
echo 'rem ', count($r), ' ', json_encode($r), PHP_EOL;
