<?php

namespace App\Services;

use InvalidArgumentException;

class QrCodeGenerator
{
    /**
     * Version parameters for Error Correction Level M (versions 1-4).
     *
     * @var array<int, array{size: int, data_codewords: int, ec_per_block: int, blocks: int, alignment: list<int>}>
     */
    private const array VERSION_SPEC = [
        1 => ['size' => 21, 'data_codewords' => 16, 'ec_per_block' => 10, 'blocks' => 1, 'alignment' => []],
        2 => ['size' => 25, 'data_codewords' => 28, 'ec_per_block' => 16, 'blocks' => 1, 'alignment' => [6, 18]],
        3 => ['size' => 29, 'data_codewords' => 44, 'ec_per_block' => 26, 'blocks' => 1, 'alignment' => [6, 22]],
        4 => ['size' => 33, 'data_codewords' => 64, 'ec_per_block' => 18, 'blocks' => 2, 'alignment' => [6, 26]],
    ];

    /**
     * Precomputed 15-bit format info values for EC Level M (00) and masks 0-7 (XOR 0x5412).
     *
     * @var array<int, int>
     */
    private const array FORMAT_INFO_M = [
        0 => 0x5412,
        1 => 0x5125,
        2 => 0x5E7C,
        3 => 0x5B4B,
        4 => 0x45F9,
        5 => 0x40CE,
        6 => 0x4F97,
        7 => 0x4AA0,
    ];

    /**
     * Generate raw PNG binary bytes for a scannable QR code encoding the given text.
     */
    public function toPng(string $text, int $pixelSize = 240): string
    {
        $matrix = $this->buildMatrix($text);
        $count = count($matrix);
        $quiet = 4;
        $totalModules = $count + ($quiet * 2);
        $scale = max(1, (int) floor($pixelSize / $totalModules));
        $imgSize = $totalModules * $scale;

        $image = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $dark = imagecolorallocate($image, 15, 27, 61);
        imagefill($image, 0, 0, $white);

        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x = ($c + $quiet) * $scale;
                    $y = ($r + $quiet) * $scale;
                    imagefilledrectangle($image, $x, $y, $x + $scale - 1, $y + $scale - 1, $dark);
                }
            }
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }

    /**
     * Generate a base64 PNG data URI for embedding in HTML emails or views.
     */
    public function toDataUri(string $text, int $pixelSize = 240): string
    {
        return 'data:image/png;base64,'.base64_encode($this->toPng($text, $pixelSize));
    }

    /**
     * Build the QR code boolean module matrix (ISO/IEC 18004, Byte mode, EC Level M).
     *
     * @return list<list<bool>>
     */
    public function buildMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $byteCount = count($bytes);

        $version = $this->selectVersion($byteCount);
        $spec = self::VERSION_SPEC[$version];
        $size = $spec['size'];

        $codewords = $this->encodeCodewords($bytes, $spec);

        $grid = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $this->placeFinderPattern($grid, $reserved, 0, 0);
        $this->placeFinderPattern($grid, $reserved, 0, $size - 7);
        $this->placeFinderPattern($grid, $reserved, $size - 7, 0);
        $this->placeTimingPatterns($grid, $reserved, $size);
        $this->placeAlignmentPatterns($grid, $reserved, $spec['alignment'], $size);
        $this->reserveFormatAreas($grid, $reserved, $size);
        $this->placeDataBits($grid, $reserved, $codewords, $size);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = $grid;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $this->applyMask($grid, $reserved, $size, $mask);
            $this->writeFormatInfo($candidate, $size, self::FORMAT_INFO_M[$mask]);
            $score = $this->calculatePenalty($candidate, $size);

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        unset($bestMask);

        return $bestMatrix;
    }

    private function selectVersion(int $byteCount): int
    {
        foreach (self::VERSION_SPEC as $version => $spec) {
            if ($byteCount <= $spec['data_codewords'] - 2) {
                return $version;
            }
        }

        throw new InvalidArgumentException('QR payload exceeds supported length.');
    }

    /**
     * @param  list<int>  $bytes
     * @param  array{size: int, data_codewords: int, ec_per_block: int, blocks: int, alignment: list<int>}  $spec
     * @return list<int>
     */
    private function encodeCodewords(array $bytes, array $spec): array
    {
        $bits = [];
        $appendBits = static function (int $value, int $length) use (&$bits): void {
            for ($i = $length - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        // Byte mode indicator (0100) + 8-bit character count
        $appendBits(0b0100, 4);
        $appendBits(count($bytes), 8);

        foreach ($bytes as $byte) {
            $appendBits($byte, 8);
        }

        $capacityBits = $spec['data_codewords'] * 8;
        $terminator = min(4, $capacityBits - count($bits));
        $appendBits(0, $terminator);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($b = 0; $b < 8; $b++) {
                $byte = ($byte << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $byte;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($dataCodewords) < $spec['data_codewords']) {
            $dataCodewords[] = $padBytes[$padIndex % 2];
            $padIndex++;
        }

        $blocksCount = $spec['blocks'];
        $blockDataSize = intdiv($spec['data_codewords'], $blocksCount);
        $dataBlocks = [];
        $ecBlocks = [];

        for ($b = 0; $b < $blocksCount; $b++) {
            $block = array_slice($dataCodewords, $b * $blockDataSize, $blockDataSize);
            $dataBlocks[] = $block;
            $ecBlocks[] = $this->reedSolomon($block, $spec['ec_per_block']);
        }

        $interleaved = [];
        for ($i = 0; $i < $blockDataSize; $i++) {
            for ($b = 0; $b < $blocksCount; $b++) {
                $interleaved[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $spec['ec_per_block']; $i++) {
            for ($b = 0; $b < $blocksCount; $b++) {
                $interleaved[] = $ecBlocks[$b][$i];
            }
        }

        return $interleaved;
    }

    /**
     * Compute Reed-Solomon error correction codewords over GF(256) (poly 0x11d).
     *
     * @param  list<int>  $data
     * @return list<int>
     */
    private function reedSolomon(array $data, int $ecCount): array
    {
        $generator = [1];
        $root = 1;

        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            for ($j = 0; $j < count($generator); $j++) {
                $next[$j] ^= $generator[$j];
                $next[$j + 1] ^= $this->gfMultiply($generator[$j], $root);
            }
            $generator = $next;
            $root = $this->gfMultiply($root, 2);
        }

        $remainder = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $ecCount; $i++) {
                $remainder[$i] ^= $this->gfMultiply($generator[$i + 1], $factor);
            }
        }

        return $remainder;
    }

    private function gfMultiply(int $a, int $b): int
    {
        $result = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $result ^= $a;
            }
            $carry = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($carry) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $result;
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     */
    private function placeFinderPattern(array &$grid, array &$reserved, int $row, int $col): void
    {
        $size = count($grid);
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $row + $r;
                $cc = $col + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $isBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                $isCenter = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                $isInside = $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6;
                $grid[$rr][$cc] = $isInside && ($isBorder || $isCenter);
                $reserved[$rr][$cc] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     */
    private function placeTimingPatterns(array &$grid, array &$reserved, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            if (! $reserved[6][$i]) {
                $grid[6][$i] = $dark;
                $reserved[6][$i] = true;
            }
            if (! $reserved[$i][6]) {
                $grid[$i][6] = $dark;
                $reserved[$i][6] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $coords
     */
    private function placeAlignmentPatterns(array &$grid, array &$reserved, array $coords, int $size): void
    {
        foreach ($coords as $row) {
            foreach ($coords as $col) {
                if ($reserved[$row][$col]) {
                    continue;
                }
                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $rr = $row + $r;
                        $cc = $col + $c;
                        if ($rr >= 0 && $rr < $size && $cc >= 0 && $cc < $size) {
                            $grid[$rr][$cc] = max(abs($r), abs($c)) !== 1;
                            $reserved[$rr][$cc] = true;
                        }
                    }
                }
            }
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     */
    private function reserveFormatAreas(array &$grid, array &$reserved, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        // Dark module
        $grid[$size - 8][8] = true;
        $reserved[$size - 8][8] = true;
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $codewords
     */
    private function placeDataBits(array &$grid, array $reserved, array $codewords, int $size): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }

            for ($i = 0; $i < $size; $i++) {
                $row = $upward ? ($size - 1 - $i) : $i;
                for ($dx = 0; $dx <= 1; $dx++) {
                    $c = $col - $dx;
                    if ($reserved[$row][$c]) {
                        continue;
                    }
                    $dark = false;
                    if ($bitIndex < $totalBits) {
                        $byte = $codewords[intdiv($bitIndex, 8)];
                        $dark = (($byte >> (7 - ($bitIndex % 8))) & 1) === 1;
                        $bitIndex++;
                    }
                    $grid[$row][$c] = $dark;
                }
            }
            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     * @param  list<list<bool>>  $reserved
     * @return list<list<bool>>
     */
    private function applyMask(array $grid, array $reserved, int $size, int $mask): array
    {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                };
                if ($invert) {
                    $grid[$r][$c] = ! $grid[$r][$c];
                }
            }
        }

        return $grid;
    }

    /**
     * @param  list<list<bool>>  $grid
     */
    private function writeFormatInfo(array &$grid, int $size, int $formatBits): void
    {
        for ($i = 0; $i < 15; $i++) {
            $bit = (($formatBits >> $i) & 1) === 1;

            // Vertical copy (left)
            if ($i < 6) {
                $grid[$i][8] = $bit;
            } elseif ($i < 8) {
                $grid[$i + 1][8] = $bit;
            } else {
                $grid[$size - 15 + $i][8] = $bit;
            }

            // Horizontal copy (top-left & top-right)
            if ($i < 8) {
                $grid[8][$size - 1 - $i] = $bit;
            } elseif ($i < 9) {
                $grid[8][15 - $i] = $bit;
            } else {
                $grid[8][14 - $i] = $bit;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $grid
     */
    private function calculatePenalty(array $grid, int $size): int
    {
        $penalty = 0;

        // Rule 1: adjacent modules in row/col with same color
        for ($r = 0; $r < $size; $r++) {
            $rowRun = 1;
            $colRun = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($grid[$r][$c] === $grid[$r][$c - 1]) {
                    $rowRun++;
                } else {
                    if ($rowRun >= 5) {
                        $penalty += $rowRun - 2;
                    }
                    $rowRun = 1;
                }
                if ($grid[$c][$r] === $grid[$c - 1][$r]) {
                    $colRun++;
                } else {
                    if ($colRun >= 5) {
                        $penalty += $colRun - 2;
                    }
                    $colRun = 1;
                }
            }
            if ($rowRun >= 5) {
                $penalty += $rowRun - 2;
            }
            if ($colRun >= 5) {
                $penalty += $colRun - 2;
            }
        }

        // Rule 2: 2x2 blocks of same color
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $color = $grid[$r][$c];
                if ($color === $grid[$r][$c + 1] && $color === $grid[$r + 1][$c] && $color === $grid[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }
}
