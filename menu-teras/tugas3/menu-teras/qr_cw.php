<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

use App\Services\QrCodeEncoder;

$build = Closure::bind(fn (array $b, int $v, int $e) => QrCodeEncoder::buildCodewords($b, $v, $e), null, QrCodeEncoder::class);
$ecIndex = Closure::bind(fn (string $e) => QrCodeEncoder::ecIndex($e), null, QrCodeEncoder::class);

$bytes = array_values(unpack('C*', $argv[1] ?? 'HELLO WORLD'));
$ver = isset($argv[3]) && $argv[3] !== '0' ? (int) $argv[3] : 1;
echo json_encode($build($bytes, $ver, $ecIndex($argv[2] ?? 'Q'))), PHP_EOL;
