<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
$pm = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMultiply($a, $b), null, QrCodeEncoder::class);
echo 'mul ', implode(',', $pm([1,1],[1,2])), PHP_EOL;
echo 'mod x2/(x+1) ', implode(',', $mod([1,0,0],[1,1])), PHP_EOL;
echo 'mod x3/(x+1) ', implode(',', $mod([1,0,0,0],[1,1])), PHP_EOL;
$data = [64,180,132,84,196,196,242,5,116,245,36,196,64,236,17,236];
echo 'mod data/gen2 ', implode(',', $mod($data,[1,3,2])), PHP_EOL;
