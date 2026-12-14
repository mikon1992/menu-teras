<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

use App\Services\QrCodeEncoder;
use App\Services\QrTables;

$total = Closure::bind(fn (int $v, int $e) => QrCodeEncoder::totalDataCodewords($v, $e), null, QrCodeEncoder::class);
$ec = Closure::bind(fn (array $d, int $n) => QrCodeEncoder::errorCorrection($d, $n), null, QrCodeEncoder::class);

echo 'total1M ', $total(1, 1), PHP_EOL;
foreach (QrTables::RS_BLOCKS[1] as [$tc, $dc]) {
    echo "block total=$tc data=$dc ec=", $tc - $dc, PHP_EOL;
    $data = array_slice(range(1, $dc), 0, $dc);
    echo '  ec ', json_encode($ec($data, $tc - $dc)), PHP_EOL;
}
