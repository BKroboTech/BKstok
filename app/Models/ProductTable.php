<?php

namespace App\Models;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

final class ProductTable
{
    private static function check(bool $ok, string $message = 'Dosya yapısını kontrol edin.'): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['file' => __($message)]);
        }
    }

    public static function read(UploadedFile $file): array
    {
        $format = strtolower($file->getClientOriginalExtension());
        if ($format === 'xlsx') {
            $rows = self::excel($file->getRealPath());
        } else {
            $raw = $file->get();
            self::check(mb_check_encoding($raw, 'UTF-8') && ! str_contains($raw, "\0"), 'UTF-8 metin dosyası seçin.');
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
            $rows = match ($format) {
                'json' => self::json($raw),
                'csv' => self::csv($raw),
                default => throw ValidationException::withMessages(['file' => __('CSV, JSON veya XLSX seçin.')]),
            };
        }
        self::check(count($rows) >= 2 && count($rows) <= 201, 'Başlık ve 1–200 ürün gerekir.');
        $headers = array_map('trim', array_shift($rows));
        self::check(count($headers) <= 40 && count(array_unique($headers)) === count($headers) && ! in_array('', $headers, true), 'En fazla 40 farklı, boş olmayan sütun başlığı kullanın.');
        foreach ($headers as $header) {
            self::check(mb_strlen($header) <= 100);
        }
        foreach ($rows as $i => $row) {
            self::check(count($row) === count($headers), 'Kayıt '.($i + 1).' sütun sayısı başlıkla eşleşmiyor.');
        }

        return [$headers, $rows];
    }

    private static function json(string $raw): array
    {
        $data = json_decode($raw, false, 8, JSON_BIGINT_AS_STRING);
        self::check(is_array($data) && count($data) <= 200 && ($data[0] ?? null) instanceof \stdClass, 'JSON bir ürün nesneleri dizisi olmalıdır.');
        $keys = [];
        foreach ($data as $item) {
            self::check($item instanceof \stdClass);
            $keys += (array) $item;
            self::check(count($keys) <= 40);
        }
        $rows = [array_map('strval', array_keys($keys))];
        foreach ($data as $item) {
            $row = [];
            foreach ($keys as $key => $_) {
                $value = $item->$key ?? null;
                self::check(is_scalar($value) || $value === null, 'İç içe JSON alanları desteklenmiyor.');
                $row[] = (string) $value;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private static function csv(string $raw): array
    {
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, $raw);
        rewind($stream);
        $separator = count(fgetcsv($stream, 0, ';', '"', '') ?: []) > 1 ? ';' : ',';
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, 0, $separator, '"', '')) !== false) {
            if ($row !== [null]) {
                $rows[] = $row;
                self::check(count($rows) <= 201 && count($row) <= 40, 'En fazla 200 ürün ve 40 sütun yükleyin.');
            }
        }
        fclose($stream);

        return $rows;
    }

    private static function xml(ZipArchive $zip, string $path): SimpleXMLElement
    {
        $xml = $zip->getFromName($path, 2097153);
        self::check(is_string($xml) && strlen($xml) <= 2097152 && ! str_contains($xml, "\0") && stripos($xml, '<!DOCTYPE') === false && stripos($xml, '<!ENTITY') === false && mb_check_encoding($xml, 'UTF-8'));
        $root = @simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        self::check($root !== false);

        return $root;
    }

    public static function excel(string $path, int $limit = 200): array
    {
        $zip = new ZipArchive;
        self::check($zip->open($path, ZipArchive::RDONLY) === true, 'Excel çalışma kitabı açılamadı.');
        try {
            self::check($zip->numFiles <= 100);
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = strtolower($zip->getNameIndex($i));
                self::check(! isset($names[$name]) && ! str_ends_with($name, '.bin') && ! str_contains($name, 'externallinks/'));
                $names[$name] = true;
            }
            $book = self::xml($zip, 'xl/workbook.xml');
            self::check(count($book->xpath('//*[local-name()="sheet"]')) === 1, 'Tek sayfalı XLSX seçin.');
            $sheet = self::xml($zip, 'xl/worksheets/sheet1.xml');
            self::check(! $sheet->xpath('//*[local-name()="f" or local-name()="mergeCell"]'), 'Formülleri değerlere dönüştürün ve birleştirilmiş hücreleri ayırın.');
            $strings = [];
            if (isset($names['xl/sharedstrings.xml'])) {
                foreach (self::xml($zip, 'xl/sharedStrings.xml')->xpath('//*[local-name()="si"]') as $entry) {
                    $strings[] = implode('', $entry->xpath('.//*[local-name()="t"]'));
                }
            }
            $rows = [];
            $bytes = 0;
            foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') as $line) {
                $row = [];
                foreach ($line->xpath('./*[local-name()="c"]') as $cell) {
                    $index = count($row);
                    if (isset($cell['r'])) {
                        self::check((bool) preg_match('/^([A-Z]{1,2})[1-9]\d*$/D', (string) $cell['r'], $m));
                        $index = 0;
                        foreach (str_split($m[1]) as $letter) {
                            $index = 26 * $index + ord($letter) - 64;
                        }
                        $index--;
                    }
                    self::check($index >= count($row) && $index < 40);
                    $row = array_pad($row, $index, '');
                    $value = (string) ($cell->xpath('./*[local-name()="v"]')[0] ?? '');
                    $type = (string) $cell['t'];
                    if ($type === 's') {
                        self::check(ctype_digit($value) && isset($strings[(int) $value]));
                        $value = $strings[(int) $value];
                    } elseif ($type === 'inlineStr') {
                        $value = implode('', $cell->xpath('.//*[local-name()="t"]'));
                    } else {
                        self::check(in_array($type, ['', 'n', 'str', 'b', 'd'], true));
                    }
                    $bytes += strlen($value);
                    self::check($bytes <= 2097152);
                    $row[] = $value;
                }
                if (array_filter($row, 'strlen')) {
                    $rows[] = array_pad($row, count($rows[0] ?? []), '');
                    self::check(count($rows) <= $limit + 1, 'En fazla '.$limit.' satır yükleyin.');
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }
}
