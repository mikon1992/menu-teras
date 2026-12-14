<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

use App\Services\QrCodeEncoder;

$build = Closure::bind(fn (array $b, int $v, int $e) => QrCodeEncoder::buildCodewords($b, $v, $e), null, QrCodeEncoder::class);
$mods = Closure::bind(fn (int $v, array $c, int $e, int $m) => QrCodeEncoder::buildModules($v, $c, $e, $m), null, QrCodeEncoder::class);
$pen = Closure::bind(fn (array $m) => QrCodeEncoder::penalty($m), null, QrCodeEncoder::class);

$bytes = array_values(unpack('C*', 'HELLO WORLD'));
echo 'building codewords...', PHP_EOL;
$cw = $build($bytes, 1, 1);
echo 'codewords ', count($cw), ' ', json_encode($cw), PHP_EOL;

foreach (range(0, 7) as $mask) {
    echo 'mask ', $mask, '...', PHP_EOL;
    $m = $mods(1, $cw, 1, $mask);
    echo 'modules ', count($m), ' penalty ', $pen($m), PHP_EOL;
}
