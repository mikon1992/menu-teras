<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;

$exp = array_fill(0, 512, 0); $log = array_fill(0, 256, 0); $v = 1;
for ($i = 0; $i < 255; $i++) { $exp[$i] = $v; $log[$v] = $i; $v <<= 1; if (($v & 0x100) !== 0) $v ^= 0x11D; }
for ($i = 255; $i < 512; $i++) $exp[$i] = $exp[$i - 255];

function smod(array $a, array $b, array $exp, array $log): array {
    $a = array_values($a);
    while (count($a) > 1 && $a[0] === 0) array_shift($a);
    while (count($a) >= count($b)) {
        $ratio = $log[$a[0]] ^ $log[$b[0]];
        for ($i = 0; $i < count($b); $i++) $a[$i] ^= $exp[$log[$b[$i]] ^ $ratio];
        while (count($a) > 1 && $a[0] === 0) array_shift($a);
    }
    return $a;
}

$data = [64,180,132,84,196,196,242,5,116,245,36,196,64,236,17,236];
echo 'standalone gen2 ', implode(',', smod($data, [1,3,2], $exp, $log)), PHP_EOL;

$mod = Closure::bind(fn (array $a, array $b) => QrCodeEncoder::polynomialMod($a, $b), null, QrCodeEncoder::class);
echo 'class gen2     ', implode(',', $mod($data, [1,3,2])), PHP_EOL;
echo 'class gen10    ', implode(',', $mod($data, [1,216,194,159,111,199,94,95,113,157,193])), PHP_EOL;
echo 'standalone gen10 ', implode(',', smod($data, [1,216,194,159,111,199,94,95,113,157,193], $exp, $log)), PHP_EOL;
