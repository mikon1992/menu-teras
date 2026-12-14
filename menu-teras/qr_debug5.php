<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;

$pm = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMultiply($a, $b), null, QrCodeEncoder::class);
$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
$ecp = Closure::bind(fn (int $n) => QrCodeEncoder::errorCorrectPolynomial($n), null, QrCodeEncoder::class);

$data = [64,180,132,84,196,196,242,5,116,245,36,196,64,236,17,236];
foreach ([2, 10] as $n) {
    $g = $ecp($n);
    echo "gen $n: ", implode(',', $g), PHP_EOL;
    $r = $mod($data, $g);
    echo "rem $n: ", implode(',', $r), PHP_EOL;
}
