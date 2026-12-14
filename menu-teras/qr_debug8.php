<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
$ecp = Closure::bind(fn (int $n) => QrCodeEncoder::errorCorrectPolynomial($n), null, QrCodeEncoder::class);
$data = [64,180,132,84,196,196,242,5,116,245,36,196,64,236,17,236];
$g = $ecp(10);
echo 'gen ', implode(',', $g), PHP_EOL;
echo 'unshifted ', implode(',', $mod($data, $g)), PHP_EOL;
echo 'prepended ', implode(',', $mod(array_merge(array_fill(0, 10, 0), $data), $g)), PHP_EOL;
echo 'appended  ', implode(',', $mod(array_merge($data, array_fill(0, 10, 0)), $g)), PHP_EOL;
