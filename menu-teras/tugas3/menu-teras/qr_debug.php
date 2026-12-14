<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

use App\Services\QrCodeEncoder;

$gen = Closure::bind(fn (int $n) => QrCodeEncoder::errorCorrectPolynomial($n), null, QrCodeEncoder::class);
$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
$g = $gen(10);
echo 'gen10 ', json_encode($g), PHP_EOL;
echo 'len ', count($g), PHP_EOL;
echo 'mod small ', json_encode($mod([1, 2, 3, 4, 5], $g)), PHP_EOL;
