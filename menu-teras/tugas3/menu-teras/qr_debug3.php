<?php
require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

use App\Services\QrCodeEncoder;
use App\Services\QrTables;
use App\Services\QrBitBuffer;

echo 'block1 ', json_encode(QrTables::RS_BLOCKS[1]), PHP_EOL;
echo 'data16 16', PHP_EOL;

$buffer = new QrBitBuffer();
$buffer->put(4, 4);
$buffer->put(11, 8);
foreach (array_values(unpack('C*', 'HELLO WORLD')) as $b) {
    $buffer->put($b, 8);
}
$total = 16;
if ($buffer->length() + 4 <= $total * 8) {
    $buffer->put(0, 4);
}
while ($buffer->length() % 8 !== 0) {
    $buffer->putBit(false);
}
while ($buffer->length() < $total * 8) {
    $buffer->put(0xEC, 8);
    if ($buffer->length() >= $total * 8) break;
    $buffer->put(0x11, 8);
}
$dataBytes = $buffer->bytes();
echo 'dataBytes ', count($dataBytes), ' ', json_encode($dataBytes), PHP_EOL;

$ec = Closure::bind(fn (array $d, int $n) => QrCodeEncoder::errorCorrection($d, $n), null, QrCodeEncoder::class);
$data16 = array_slice($dataBytes, 0, 16);
echo 'ec ', json_encode($ec($data16, 10)), PHP_EOL;
