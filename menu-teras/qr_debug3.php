<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;

$build = Closure::bind(function (int $version, array $codewords, int $ecIndex, int $mask) {
    return QrCodeEncoder::buildModules($version, $codewords, $ecIndex, $mask);
}, null, QrCodeEncoder::class);

$codewords = Closure::bind(function (array $bytes, int $version, int $ecIndex) {
    return QrCodeEncoder::buildCodewords($bytes, $version, $ecIndex);
}, null, QrCodeEncoder::class);

$ecIndex = Closure::bind(fn (string $ec): int => QrCodeEncoder::ecIndex($ec), null, QrCodeEncoder::class);

$bytes = array_values(unpack('C*', 'HELLO WORLD'));
$cw = $codewords($bytes, 1, $ecIndex('M'));

foreach ([3, 4] as $mask) {
    $m = $build(1, $cw, $ecIndex('M'), $mask);
    echo "mask $mask ", json_encode(array_map(fn (array $row): array => array_map(fn (bool $d): int => $d ? 1 : 0, $row), $m)), PHP_EOL;
}
