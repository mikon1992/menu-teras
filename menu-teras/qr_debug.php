<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$r = new ReflectionClass(QrCodeEncoder::class);
$build = $r->getMethod('buildModules'); $build->setAccessible(true);
$penalty = $r->getMethod('penalty'); $penalty->setAccessible(true);
$codewords = $r->getMethod('buildCodewords'); $codewords->setAccessible(true);
$ec = $r->getMethod('ecIndex'); $ec->setAccessible(true);
$bytes = array_values(unpack('C*', 'HELLO WORLD'));
$cw = $codewords->invoke(null, $bytes, 1, $ec->invoke(null, 'M'));
foreach (range(0,7) as $mask) {
  $m = $build->invoke(null, 1, $cw, $ec->invoke(null, 'M'), $mask);
  echo $mask, ' ', $penalty->invoke(null, $m), PHP_EOL;
}
