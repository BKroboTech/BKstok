<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

final class MediaArchive
{
    public static function download(array $scope, #[\SensitiveParameter] string $password)
    {
        abort_unless(class_exists(ZipArchive::class) && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256), 503);
        $rows = DB::table('media_files')->where($scope)->orderBy('id')->limit(1001)->get();
        abort_if($rows->isEmpty() || $rows->count() > 1000 || $rows->sum('bytes') > InventoryVault::LIMIT, 422);
        $path = tempnam(sys_get_temp_dir(), 'bkm');
        abort_unless($path, 500);
        try {
            $zip = new ZipArchive;
            abort_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
            try {
                abort_unless($zip->setPassword($password), 500);
                $add = static function (string $name, string $bytes) use ($zip) {
                    abort_unless($zip->addFromString($name, $bytes) && $zip->setEncryptionName($name, ZipArchive::EM_AES_256), 500);
                };
                $manifest = [];
                $disk = Storage::disk('local');
                foreach ($rows as $row) {
                    abort_unless(Str::isUuid($row->id) && in_array($row->subject, ['product', 'location', 'device'], true), 409);
                    $original = 'media/'.$scope['workspace_id'].'/'.$scope['inventory_id'].'/'.$row->subject.'/'.$row->subject_id.'/'.$row->id.'/original';
                    abort_unless($disk->exists($original) && $disk->size($original) === (int) $row->bytes, 409);
                    $bytes = $disk->get($original);
                    abort_unless(is_string($bytes) && hash_equals($row->sha256, hash('sha256', $bytes)), 409);
                    $ext = strtolower(pathinfo($row->name, PATHINFO_EXTENSION));
                    abort_unless(in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf', 'txt', 'step', 'stp'], true), 409);
                    $name = 'files/'.$row->id.'.'.$ext;
                    $add($name, $bytes);
                    $manifest[] = ['path' => $name, 'subject' => $row->subject, 'subject_id' => $row->subject_id,
                        'kind' => $row->kind, 'series' => $row->series, 'revision' => $row->revision, 'sha256' => $row->sha256,
                        'name' => $row->name, 'purchase_id' => $row->purchase_id, 'bytes' => $row->bytes];
                }
                $add('manifest.json', json_encode(['version' => 1, 'files' => $manifest], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            } finally {
                abort_unless($zip->close(), 500);
            }
            $archive = file_get_contents($path);
            abort_unless(is_string($archive) && $archive !== '', 500);

            return response($archive, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="media.zip"', 'X-Content-Type-Options' => 'nosniff']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
