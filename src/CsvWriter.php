<?php

/**
 * Penulis CSV kecil yang rapi dibuka di Excel.
 *
 * - Menggunakan UTF-8 BOM agar karakter Indonesia tampil benar.
 * - Escaping mengikuti RFC 4180 (kutip ganda di-escape dua kali).
 */

declare(strict_types=1);

final class CsvWriter
{
    /** @param resource $handle */
    public function __construct(private $handle)
    {
        fwrite($handle, "\xEF\xBB\xBF");
    }

    public static function open(string $path)
    {
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Tidak bisa membuka file: {$path}");
        }

        return new self($handle);
    }

    /** @param list<string|int|float|null> $row */
    public function write(array $row): void
    {
        $escaped = array_map([$this, 'esc'], $row);
        fputcsv($this->handle, $escaped, ',', '"', '\\');
    }

    /** @param list<list<string|int|float|null>> $rows */
    public function writeAll(array $rows): int
    {
        foreach ($rows as $row) {
            $this->write($row);
        }

        return count($rows);
    }

    private function esc(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        // Cegah cell injection saat dibuka di Excel (=, +, -, @ di awal).
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
            $text = "'" . $text;
        }

        return $text;
    }

    public function close(): void
    {
        fclose($this->handle);
    }
}

if (PHP_SAPI === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'contoh-anggota.csv';
    $writer = CsvWriter::open($path);
    $writer->write(['Nama', 'HP', 'Catatan']);
    $writer->writeAll([
        ['Arfan', '081234567890', 'Admin'],
        ['Nama, dengan koma', '0812', "Kutip \"ganda\""],
        ['=1+1', '000', 'Injection dijinakkan'],
    ]);
    $writer->close();
    echo "Ditulis: {$path}" . PHP_EOL;
    echo file_get_contents($path) . PHP_EOL;
}
