<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$codewords = Closure::bind(function (array $bytes, int $version, int $ecIndex) {
    return QrCodeEncoder::buildCodewords($bytes, $version, $ecIndex);
}, null, QrCodeEncoder::class);
$ecIndex = Closure::bind(fn (string $ec): int => QrCodeEncoder::ecIndex($ec), null, QrCodeEncoder::class);
$bytes = array_values(unpack('C*', 'HELLO WORLD'));
echo json_encode($codewords($bytes, 1, $ecIndex('M'))), PHP_EOL;
