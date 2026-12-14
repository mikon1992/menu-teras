<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$r = new ReflectionClass(QrCodeEncoder::class);
$m = $r->getMethod('bchTypeInfo'); $m->setAccessible(true);
foreach ([0,1,2,3,4,5,6,7] as $mask) {
  echo $mask, ' ', sprintf('%015b', $m->invoke(null, 0, $mask)), PHP_EOL;
}
