<?php

namespace App\Models;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class UpdateBackups
{
    private const LOG = 'system/pre-update.jsonl';

    private static function digest(string $id): string
    {
        SystemStream::check(Str::isUuid($id));
        $disk = Storage::disk('local');
        $path = "system/$id.bksafe";
        SystemStream::check($disk->exists($path) && $disk->size($path) > 0);
        $hash = hash_file('sha256', $disk->path($path));
        SystemStream::check(is_string($hash));

        return $hash;
    }

    public static function record(string $id): array
    {
        $disk = Storage::disk('local');
        $entry = ['id' => $id, 'time' => now()->toIso8601String(), 'sha256' => self::digest($id)];
        $line = json_encode($entry, JSON_THROW_ON_ERROR)."\n";
        SystemStream::check(file_put_contents($disk->path(self::LOG), $line, FILE_APPEND | LOCK_EX) === strlen($line));

        return self::verifyLatest();
    }

    public static function verifyLatest(): array
    {
        $disk = Storage::disk('local');
        SystemStream::check($disk->exists(self::LOG));
        $lines = file($disk->path(self::LOG), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        SystemStream::check(is_array($lines) && count($lines) > 0);
        $ids = [];
        foreach (array_reverse(array_slice($lines, -5)) as $line) {
            $entry = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $id = $entry['id'] ?? null;
            SystemStream::check(is_string($id) && ! in_array($id, $ids, true)
                && self::digest($id) === ($entry['sha256'] ?? null));
            $ids[] = $id;
        }

        return $ids;
    }
}
