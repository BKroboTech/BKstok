<?php

namespace App\Models;

final class StockMath
{
    public const BUCKETS = ['available', 'faulty', 'reserved', 'loaned'];

    private const UNITS = [
        'm' => ['length', '1'], 'cm' => ['length', '0.01'], 'mm' => ['length', '0.001'], 'km' => ['length', '1000'],
        'kg' => ['mass', '1'], 'g' => ['mass', '0.001'], 'mg' => ['mass', '0.000001'],
        'L' => ['volume', '1'], 'mL' => ['volume', '0.001'],
    ];

    public static function amount(string $input, object $product, ?string $unit = null, ?string $pack = null, bool $zero = false): string
    {
        InventoryTree::ensure((bool) preg_match('/^\d{1,14}(\.\d{1,4})?$/D', $input), 'En fazla 14 tam ve 4 ondalık basamak kullanın.');
        $base = $product->unit;
        $unit ??= $base;
        $value = $input;
        if ($unit === '@pack') {
            InventoryTree::ensure($pack !== null && bccomp($input, bcadd($input, '0', 0), 4) === 0, 'Ambalaj oranı ve tam paket sayısı gerekli.');
            $value = bcmul($input, $pack, 8);
        } elseif ($unit !== $base) {
            $a = self::UNITS[$unit] ?? null;
            $b = self::UNITS[$base] ?? null;
            InventoryTree::ensure($product->tracking === 'measure' && $a && $b && $a[0] === $b[0], 'Birimler uyumlu değil.');
            $value = bcdiv(bcmul($input, $a[1], 12), $b[1], 16);
        }
        $scale = $product->tracking === 'measure' ? 4 : 0;
        InventoryTree::ensure(bccomp($value, bcadd($value, '0', $scale), 16) === 0, 'Sonuç tam adet veya en fazla dört basamaklı ölçü olmalıdır.');
        $value = bcadd($value, '0', 4);
        InventoryTree::ensure(($zero || bccomp($value, '0', 4) > 0) && bccomp($value, '99999999999999.9999', 4) <= 0, 'Miktar sınırını kontrol edin.');

        return $value;
    }

    public static function totals(iterable $rows, ?object $rules): array
    {
        $totals = array_fill_keys(self::BUCKETS, '0.0000');
        foreach ($rows as $row) {
            foreach (self::BUCKETS as $bucket) {
                $totals[$bucket] = bcadd($totals[$bucket], (string) $row->$bucket, 4);
            }
        }
        $owned = array_reduce($totals, fn ($a, $b) => bcadd($a, $b, 4), '0');
        $a = $totals['available'];
        $level = match (true) {
            bccomp($a, '0', 4) === 0 => 'empty',
            $rules?->critical !== null && bccomp($a, $rules->critical, 4) <= 0 => 'critical',
            $rules?->minimum !== null && bccomp($a, $rules->minimum, 4) < 0 => 'low',
            $rules?->maximum !== null && bccomp($a, $rules->maximum, 4) > 0 => 'excess',
            default => 'normal'
        };
        $need = $rules?->target !== null && bccomp($rules->target, $a, 4) > 0 ? bcsub($rules->target, $a, 4) : '0.0000';

        return $totals + ['owned' => $owned, 'physical' => bcsub($owned, $totals['loaned'], 4), 'level' => $level, 'need' => $need];
    }
}
