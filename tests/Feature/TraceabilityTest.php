<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

final class TraceabilityTest extends TestCase
{
    public function test_catalog_matches_traceability_without_gaps_or_duplicates(): void
    {
        $counts = ['FR' => 19, 'USR' => 18, 'CAT' => 18, 'PRD' => 24, 'MED' => 28, 'AI' => 38, 'STK' => 44, 'BAK' => 36, 'TEC' => 30];
        $expected = [];
        foreach ($counts as $prefix => $count) {
            foreach (range(1, $count) as $n) {
                $expected[] = sprintf('%s-%03d', $prefix, $n);
            }
        }
        sort($expected);
        $read = static function (string $name): array {
            $rows = [];
            foreach (file(dirname(__DIR__, 2)."/docs/$name.md") as $line) {
                if (! preg_match('/^\|\s*[A-Z]+-\d+/', $line)) {
                    continue;
                }
                $row = array_map('trim', explode('|', trim(trim($line), '|')));
                if (isset($rows[$row[0]])) {
                    self::fail("Duplicate $name ID ".$row[0]);
                }
                $rows[$row[0]] = $row;
            }
            ksort($rows);

            return $rows;
        };
        $catalog = $read('REQUIREMENTS');
        $trace = $read('TRACEABILITY');
        self::assertSame($expected, array_keys($catalog));
        self::assertSame($expected, array_keys($trace));
        $errors = [];
        foreach ($trace as $id => $row) {
            if (count($row) !== 5 || array_slice($row, 0, 2) !== $catalog[$id] || $row[2] === '' || $row[3] !== 'T-'.$id || $row[4] === '') {
                $errors[] = $id;
            }
            if (preg_match('/(\w+Test)::(test_\w+)/', end($row), $match) && ! method_exists(__NAMESPACE__.'\\'.$match[1], $match[2])) {
                $errors[] = $match[0];
            }
        }
        self::assertSame([], $errors);
    }
}
