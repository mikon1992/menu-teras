<?php
require '/var/www/html/vendor/autoload.php';
use App\Services\QrCodeEncoder;
$m = (new ReflectionClass(QrCodeEncoder::class))->getMethod('bchTypeInfo');
$m->setAccessible(true);
$ec = ['L'=>1,'M'=>0,'Q'=>3,'H'=>2];
foreach ($ec as $name => $code) {
  for ($mask = 0; $mask < 8; $mask++) {
    echo $name, $mask, ' ', sprintf('%015b', $m->invoke(null, ($code << 3) | $mask)), PHP_EOL;
  }
}
