<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class VaultReplica
{
    public static function sync(array $scope, int $actor, Carbon $time): void
    {
        $disk = config('filesystems.disks.vault_remote');
        abort_unless(filled($disk['host']) && filled($disk['username']) && filled($disk['privateKey'])
            && preg_match('~^SHA256:[A-Za-z0-9+/]{43}=?$~D', (string) $disk['hostFingerprint']), 422);
        abort_unless(DB::table('users')->where('id', $actor)->where('active', true)->exists()
            && DB::table('inventory_members')->where($scope)->where('user_id', $actor)
                ->where('role', 'admin')->where('state', 'active')->exists(), 403);
        if (DB::table('vault_monitors')->where($scope)->value('paused')) {
            return;
        }

        $remote = Storage::disk('vault_remote');
        $local = Storage::disk('local');
        $date = $time->copy()->timezone('Europe/Istanbul')->toDateString();
        $cycles = DB::table('vault_cycles')->where($scope)->where('retain_until', '>=', $date)
            ->orderByDesc('scheduled_on')->pluck('reference');
        foreach ($cycles as $reference) {
            abort_unless(Str::isUuid($reference), 422);
            $path = "backups/{$scope['workspace_id']}/{$scope['inventory_id']}/$reference.bksafe";
            $digest = hash_file('sha256', $local->path($path));
            abort_unless(is_string($digest), 500);
            if ($remote->exists($path)) {
                self::verify($path, $digest);
                continue;
            }
            $temporary = $path.'.'.Str::uuid().'.part';
            $source = $local->readStream($path);
            abort_unless(is_resource($source), 500);
            try {
                abort_unless($remote->writeStream($temporary, $source, ['visibility' => 'private']), 500);
                self::verify($temporary, $digest);
                abort_unless($remote->move($temporary, $path), 500);
            } finally {
                if (is_resource($source)) {
                    fclose($source);
                }
                if ($remote->exists($temporary)) {
                    $remote->delete($temporary);
                }
            }
        }
    }

    private static function verify(string $path, string $digest): void
    {
        $stream = Storage::disk('vault_remote')->readStream($path);
        abort_unless(is_resource($stream), 500);
        try {
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            abort_unless(hash_equals($digest, hash_final($hash)), 500);
        } finally {
            fclose($stream);
        }
    }
}
