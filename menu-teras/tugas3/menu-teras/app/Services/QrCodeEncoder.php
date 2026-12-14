<?php

namespace App\Services;

/**
 * Encoder QR Code mandiri (versi 1-40, mode byte, tingkat koreksi L/M/Q/H).
 *
 * Tidak meminta paket tambahan. Algoritma mengikuti spesifikasi QR Code:
 * pembentukan kode data, Reed-Solomon, interleaving, penempatan modul,
 * pemilihan mask, dan penilaian hindari pola.
 */
final class QrCodeEncoder
{
    private const PAD0 = 0xEC;

    private const PAD1 = 0x11;

    /** @var array{int, list{int}}|null */
    private static ?array $galois = null;

    /**
     * Menghasilkan matriks modul QR.
     *
     * @return array{0: list<list{bool}>, 1: int} [matriks, ukuran modul]
     *
     * @throws \InvalidArgumentException bila data terlalu panjang atau tingkat koreksi tidak dikenal
     */
    public static function generate(string $data, string $ecLevel = 'Q', ?int $version = null): array
    {
        $ecIndex = self::ecIndex($ecLevel);
        $bytes = array_values(unpack('C*', $data) ?: []);

        if ($version === null) {
            for ($candidate = 1; $candidate <= 40; $candidate++) {
                $bitLength = 4 + ($candidate < 10 ? 8 : 16) + (count($bytes) * 8);
                $capacity = self::totalDataCodewords($candidate, $ecIndex) * 8;

                if ($bitLength <= $capacity) {
                    $version = $candidate;
                    break;
                }
            }
        }

        if ($version === null || $version < 1 || $version > 40) {
            throw new \InvalidArgumentException('Data terlalu panjang untuk kode QR versi 40.');
        }

        $codewords = self::buildCodewords($bytes, $version, $ecIndex);
        $bestModules = null;
        $bestPenalty = null;

        for ($mask = 0; $mask < 8; $mask++) {
            $modules = self::buildModules($version, $codewords, $ecIndex, $mask);
            $penalty = self::penalty($modules);

            if ($bestPenalty === null || $penalty < $bestPenalty) {
                $bestModules = $modules;
                $bestPenalty = $penalty;
            }
        }

        /** @var list<list{bool}> $bestModules */
        return [$bestModules, count($bestModules)];
    }

    private static function ecIndex(string $ecLevel): int
    {
        return match (strtoupper($ecLevel)) {
            'L' => 0,
            'M' => 1,
            'Q' => 2,
            'H' => 3,
            default => throw new \InvalidArgumentException('Tingkat koreksi QR harus L, M, Q, atau H.'),
        };
    }

    /**
     * @param list{int} $bytes
     *
     * @return list{int}
     */
    private static function totalDataCodewords(int $version, int $ecIndex): int
    {
        $total = 0;

        foreach (QrTables::RS_BLOCKS[($version - 1) * 4 + $ecIndex] as $block) {
            $total += $block[1];
        }

        return $total;
    }

    /**
     * @param list{int} $bytes
     *
     * @return list{int}
     */
    private static function buildCodewords(array $bytes, int $version, int $ecIndex): array
    {
        $buffer = new QrBitBuffer();
        $buffer->put(4, 4); // mode: byte
        $buffer->put(count($bytes), $version < 10 ? 8 : 16);

        foreach ($bytes as $byte) {
            $buffer->put($byte, 8);
        }

        $totalData = self::totalDataCodewords($version, $ecIndex);

        if ($buffer->length() + 4 <= $totalData * 8) {
            $buffer->put(0, 4); // terminator
        }

        while ($buffer->length() % 8 !== 0) {
            $buffer->putBit(false);
        }

        while ($buffer->length() < $totalData * 8) {
            $buffer->put(self::PAD0, 8);

            if ($buffer->length() >= $totalData * 8) {
                break;
            }

            $buffer->put(self::PAD1, 8);
        }

        $dataBytes = $buffer->bytes();
        $blocks = QrTables::RS_BLOCKS[($version - 1) * 4 + $ecIndex];
        $groups = [];
        $offset = 0;

        foreach ($blocks as $block) {
            $totalCount = $block[0];
            $dataCount = $block[1];
            $data = array_slice($dataBytes, $offset, $dataCount);
            $offset += $dataCount;
            $ecLength = $totalCount - $dataCount;
            $groups[] = [$data, self::errorCorrection($data, $ecLength)];
        }

        if ($offset !== count($dataBytes)) {
            throw new \RuntimeException('Panitia kode QR tidak sesuai kapasitas.');
        }

        return self::interleave($groups);
    }

    /**
     * @param list{int} $data
     *
     * @return list{int}
     */
    private static function errorCorrection(array $data, int $ecLength): array
    {
        $generator = self::errorCorrectPolynomial($ecLength);

        // Kode data digeser ke atas sebanyak jumlah kode ECC sebelum dibagi.
        $shifted = array_merge($data, array_fill(0, $ecLength, 0));
        $remainder = self::polynomialMod($shifted, $generator);
        $remainder = array_pad($remainder, $ecLength, 0);
        $ec = array_slice($remainder, -$ecLength);

        return $ec;
    }

    /**
     * @param list{array{0: list{int}, 1: list{int}}} $groups
     *
     * @return list{int}
     */
    private static function interleave(array $groups): array
    {
        $maxData = max(array_map(static fn (array $group): int => count($group[0]), $groups));
        $maxEc = max(array_map(static fn (array $group): int => count($group[1]), $groups));
        $output = [];

        for ($i = 0; $i < $maxData; $i++) {
            foreach ($groups as $group) {
                $data = $group[0];
                $ec = $group[1];

                if ($i < count($data)) {
                    $output[] = $data[$i];
                }
            }
        }

        for ($i = 0; $i < $maxEc; $i++) {
            foreach ($groups as $group) {
                $ec = $group[1];

                if ($i < count($ec)) {
                    $output[] = $ec[$i];
                }
            }
        }

        return $output;
    }

    /**
     * @param list{int} $data
     *
     * @return list{int}
     */
    private static function errorCorrectPolynomial(int $ecLength): array
    {
        self::initGalois();

        $polynomial = [1];

        for ($i = 0; $i < $ecLength; $i++) {
            $polynomial = self::polynomialMultiply($polynomial, [1, self::$galois[0][$i]]);
        }

        return $polynomial;
    }

    /**
     * @param list{int} $number
     *
     * @return list{int}
     */
    private static function polynomialMultiply(array $number, array $divisor): array
    {
        self::initGalois();

        $result = array_fill(0, count($number) + count($divisor) - 1, 0);

        foreach ($number as $i => $a) {
            foreach ($divisor as $j => $b) {
                $result[$i + $j] ^= self::$galois[0][self::$galois[1][$a] + self::$galois[1][$b]];
            }
        }

        return self::trimPolynomial($result);
    }

    /**
     * @param list{int} $number
     * @param list{int} $divisor
     *
     * @return list{int}
     */
    private static function polynomialMod(array $number, array $divisor): array
    {
        if (count($number) < count($divisor)) {
            return $number;
        }

        self::initGalois();

        $ratio = self::$galois[1][$number[0]] - self::$galois[1][$divisor[0]];
        $copy = $number;

        for ($i = 0; $i < count($divisor); $i++) {
            $copy[$i] ^= self::$galois[0][self::$galois[1][$divisor[$i]] + $ratio];
        }

        return self::polynomialMod(self::trimPolynomial($copy), $divisor);
    }

    /**
     * @param list{int} $number
     *
     * @return list{int}
     */
    private static function trimPolynomial(array $number): array
    {
        $start = 0;

        while ($start < count($number) - 1 && $number[$start] === 0) {
            $start++;
        }

        return array_slice($number, $start);
    }

    private static function initGalois(): void
    {
        if (self::$galois !== null) {
            return;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $value = 1;

        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $value;
            $log[$value] = $i;
            $value <<= 1;

            if (($value & 0x100) !== 0) {
                $value ^= 0x11D;
            }
        }

        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        self::$galois = [$exp, $log];
    }

    /**
     * @return list{0: list{int}, 1: list{int}}
     */
    private static function galois(): array
    {
        self::initGalois();

        return self::$galois;
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function buildModules(int $version, array $codewords, int $ecIndex, int $mask): array
    {
        $count = $version * 4 + 17;
        $modules = array_fill(0, $count, array_fill(0, $count, null));

        self::positionProbe($modules, 0, 0);
        self::positionProbe($modules, $count - 7, 0);
        self::positionProbe($modules, 0, $count - 7);
        self::alignmentPatterns($modules, $version);
        self::timingPatterns($modules, $count);
        self::formatInformation($modules, $count, $ecIndex, $mask, false);

        if ($version >= 7) {
            self::versionInformation($modules, $count, $version, false);
        }

        self::mapData($modules, $count, $codewords, $mask);

        return $modules;
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function positionProbe(array &$modules, int $startRow, int $startColumn): void
    {
        $count = count($modules);

        for ($row = -1; $row <= 7; $row++) {
            if ($startRow + $row <= -1 || $count <= $startRow + $row) {
                continue;
            }

            for ($column = -1; $column <= 7; $column++) {
                if ($startColumn + $column <= -1 || $count <= $startColumn + $column) {
                    continue;
                }

                $isDark = (($row >= 0 && $row <= 6 && ($column === 0 || $column === 6))
                    || ($column >= 0 && $column <= 6 && ($row === 0 || $row === 6))
                    || ($row >= 2 && $row <= 4 && $column >= 2 && $column <= 4));

                $modules[$startRow + $row][$startColumn + $column] = $isDark;
            }
        }
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function alignmentPatterns(array &$modules, int $version): void
    {
        $positions = QrTables::PATTERN_POSITIONS[$version - 1];

        foreach ($positions as $row) {
            foreach ($positions as $column) {
                if ($modules[$row][$column] !== null) {
                    continue;
                }

                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $modules[$row + $r][$column + $c] = ($r === -2 || $r === 2 || $c === -2 || $c === 2 || ($r === 0 && $c === 0));
                    }
                }
            }
        }
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function timingPatterns(array &$modules, int $count): void
    {
        for ($row = 8; $row < $count - 8; $row++) {
            if ($modules[$row][6] !== null) {
                continue;
            }

            $modules[$row][6] = ($row % 2 === 0);
        }

        for ($column = 8; $column < $count - 8; $column++) {
            if ($modules[6][$column] !== null) {
                continue;
            }

            $modules[6][$column] = ($column % 2 === 0);
        }
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function formatInformation(array &$modules, int $count, int $ecIndex, int $mask, bool $test): void
    {
        $ecCodes = [1, 0, 3, 2]; // L, M, Q, H
        $data = ($ecCodes[$ecIndex] << 3) | $mask;
        $bits = self::bchTypeInfo($data);

        for ($i = 0; $i < 15; $i++) {
            $mod = (($bits >> $i) & 1) === 1;

            if ($i < 6) {
                $modules[$i][8] = $mod;
            } elseif ($i < 8) {
                $modules[$i + 1][8] = $mod;
            } else {
                $modules[$count - 15 + $i][8] = $mod;
            }
        }

        for ($i = 0; $i < 15; $i++) {
            $mod = (($bits >> $i) & 1) === 1;

            if ($i < 8) {
                $modules[8][$count - $i - 1] = $mod;
            } elseif ($i < 9) {
                $modules[8][15 - $i - 1 + 1] = $mod;
            } else {
                $modules[8][15 - $i - 1] = $mod;
            }
        }

        $modules[$count - 8][8] = ! $test;
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function versionInformation(array &$modules, int $count, int $version, bool $test): void
    {
        $bits = self::bchTypeNumber($version);

        for ($i = 0; $i < 18; $i++) {
            $mod = (($bits >> $i) & 1) === 1;
            $a = $count - 11 + $i % 3;
            $b = intdiv($i, 3);

            $modules[$b][$a] = $mod;
            $modules[$a][$b] = $mod;
        }
    }

    /**
     * @param list<list{bool|null}> $modules
     * @param list{int} $codewords
     */
    private static function mapData(array &$modules, int $count, array $codewords, int $mask): void
    {
        $increment = -1;
        $row = $count - 1;
        $bitIndex = 7;
        $byteIndex = 0;
        $maskFunction = self::maskFunction($mask);

        for ($column = $count - 1; $column > 0; $column -= 2) {
            if ($column === 6) {
                $column -= 1;
            }

            while (true) {
                for ($c = 0; $c < 2; $c++) {
                    if ($modules[$row][$column - $c] === null) {
                        $dark = false;

                        if ($byteIndex < count($codewords)) {
                            $dark = (($codewords[$byteIndex] >> $bitIndex) & 1) === 1;
                        }

                        if ($maskFunction($row, $column - $c)) {
                            $dark = ! $dark;
                        }

                        $modules[$row][$column - $c] = $dark;
                        $bitIndex--;

                        if ($bitIndex === -1) {
                            $byteIndex++;
                            $bitIndex = 7;
                        }
                    }
                }

                $row += $increment;

                if ($row < 0 || $count <= $row) {
                    $row -= $increment;
                    $increment = - $increment;
                    break;
                }
            }
        }
    }

    /**
     * @param list<list{bool}> $modules
     */
    private static function penalty(array $modules): int|float
    {
        $count = count($modules);
        $penalty = 0;

        // Level 1: pola panjang yang berurutan.
        for ($row = 0; $row < $count; $row++) {
            for ($column = 0; $column < $count; $column++) {
                $sameCount = 0;
                $dark = $modules[$row][$column];

                for ($r = -1; $r <= 1; $r++) {
                    if ($row + $r < 0 || $count <= $row + $r) {
                        continue;
                    }

                    for ($c = -1; $c <= 1; $c++) {
                        if ($column + $c < 0 || $count <= $column + $c) {
                            continue;
                        }

                        if ($r === 0 && $c === 0) {
                            continue;
                        }

                        if ($dark === $modules[$row + $r][$column + $c]) {
                            $sameCount++;
                        }
                    }
                }

                if ($sameCount > 5) {
                    $penalty += 3 + $sameCount - 5;
                }
            }
        }

        // Level 2: blok 2x2 yang sama.
        for ($row = 0; $row < $count - 1; $row++) {
            for ($column = 0; $column < $count - 1; $column++) {
                $dark = 0;

                if ($modules[$row][$column]) {
                    $dark++;
                }
                if ($modules[$row + 1][$column]) {
                    $dark++;
                }
                if ($modules[$row][$column + 1]) {
                    $dark++;
                }
                if ($modules[$row + 1][$column + 1]) {
                    $dark++;
                }

                if ($dark === 0 || $dark === 4) {
                    $penalty += 3;
                }
            }
        }

        // Level 3: pola penanda pemindai.
        for ($row = 0; $row < $count; $row++) {
            for ($column = 0; $column < $count - 6; $column++) {
                if ($modules[$row][$column]
                    && ! $modules[$row][$column + 1]
                    && $modules[$row][$column + 2]
                    && $modules[$row][$column + 3]
                    && $modules[$row][$column + 4]
                    && ! $modules[$row][$column + 5]
                    && $modules[$row][$column + 6]) {
                    $penalty += 40;
                }
            }
        }

        for ($column = 0; $column < $count; $column++) {
            for ($row = 0; $row < $count - 6; $row++) {
                if ($modules[$row][$column]
                    && ! $modules[$row + 1][$column]
                    && $modules[$row + 2][$column]
                    && $modules[$row + 3][$column]
                    && ! $modules[$row + 4][$column]
                    && ! $modules[$row + 5][$column]
                    && $modules[$row + 6][$column]) {
                    $penalty += 40;
                }
            }
        }

        // Level 4: keseimbangan warna gelap.
        $darkCount = 0;

        for ($column = 0; $column < $count; $column++) {
            for ($row = 0; $row < $count; $row++) {
                if ($modules[$row][$column]) {
                    $darkCount++;
                }
            }
        }

        $ratio = abs(100 * $darkCount / $count / $count - 50) / 5;
        $penalty += $ratio * 10;

        return $penalty;
    }

    /**
     * @param list<list{bool|null}> $modules
     */
    private static function maskFunction(int $mask): \Closure
    {
        /** @var \Closure(int, int): bool */
        return match ($mask) {
            0 => fn (int $row, int $column): bool => ($row + $column) % 2 === 0,
            1 => fn (int $row, int $column): bool => $row % 2 === 0,
            2 => fn (int $row, int $column): bool => $column % 3 === 0,
            3 => fn (int $row, int $column): bool => ($row + $column) % 3 === 0,
            4 => fn (int $row, int $column): bool => (intdiv($row, 2) + intdiv($column, 3)) % 2 === 0,
            5 => fn (int $row, int $column): bool => ($row * $column) % 2 + ($row * $column) % 3 === 0,
            6 => fn (int $row, int $column): bool => (($row * $column) % 2 + ($row * $column) % 3) % 2 === 0,
            7 => fn (int $row, int $column): bool => (($row * $column) % 3 + ($row + $column) % 2) % 2 === 0,
            default => throw new \InvalidArgumentException('Pola mask tidak dikenal.'),
        };
    }

    private static function bchTypeInfo(int $data): int
    {
        $g15 = (1 << 10) | (1 << 8) | (1 << 5) | (1 << 4) | (1 << 2) | (1 << 1) | (1 << 0);
        $d = $data << 10;

        while (self::g15Digit($d) - self::g15Digit($g15) >= 0) {
            $d ^= $g15 << (self::g15Digit($d) - self::g15Digit($g15));
        }

        return (($data << 10) | $d) ^ ((1 << 14) | (1 << 12) | (1 << 10) | (1 << 4) | (1 << 1));
    }

    private static function bchTypeNumber(int $data): int
    {
        $g18 = (1 << 12) | (1 << 11) | (1 << 10) | (1 << 9) | (1 << 8) | (1 << 5) | (1 << 2) | (1 << 0);
        $d = $data << 12;

        while (self::g18Digit($d) - self::g18Digit($g18) >= 0) {
            $d ^= $g18 << (self::g18Digit($d) - self::g18Digit($g18));
        }

        return ($data << 12) | $d;
    }

    private static function g15Digit(int $data): int
    {
        $digit = 0;

        while ($data !== 0) {
            $digit++;
            $data >>= 1;
        }

        return $digit;
    }

    private static function g18Digit(int $data): int
    {
        $digit = 0;

        while ($data !== 0) {
            $digit++;
            $data >>= 1;
        }

        return $digit;
    }
}

/**
 * Buffer bit yang ditulis urut bit paling besar dahulu.
 */
final class QrBitBuffer
{
    /** @var list{int} */
    private array $bytes = [];

    private int $length = 0;

    public function put(int $number, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $this->putBit((($number >> $i) & 1) === 1);
        }
    }

    public function putBit(bool $bit): void
    {
        $byteIndex = intdiv($this->length, 8);

        if (! isset($this->bytes[$byteIndex])) {
            $this->bytes[$byteIndex] = 0;
        }

        if ($bit) {
            $this->bytes[$byteIndex] |= 0x80 >> ($this->length % 8);
        }

        $this->length++;
    }

    public function length(): int
    {
        return $this->length;
    }

    /**
     * @return list{int}
     */
    public function bytes(): array
    {
        $byteCount = intdiv($this->length + 7, 8);
        $bytes = array_values($this->bytes);

        return array_slice($bytes, 0, $byteCount);
    }
}
