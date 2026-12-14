<?php

require __DIR__.'/app/Services/QrTables.php';
require __DIR__.'/app/Services/QrCodeEncoder.php';

$text = $argv[1] ?? '';
$ec = $argv[2] ?? 'M';
$version = isset($argv[3]) && $argv[3] !== '0' ? (int) $argv[3] : null;

[$modules, $size] = \App\Services\QrCodeEncoder::generate($text, $ec, $version);

echo json_encode([
    'n' => $size,
    'out' => array_map(
        static fn (array $row): array => array_map(static fn (bool $dark): int => $dark ? 1 : 0, $row),
        $modules,
    ),
], JSON_THROW_ON_ERROR);
