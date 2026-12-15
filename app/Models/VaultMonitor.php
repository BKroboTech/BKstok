<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class VaultMonitor
{
    public static function configure(array $scope, int $user, bool $paused, ?int $threshold): void
    {
        DB::transaction(function () use ($scope, $user, $paused, $threshold) {
            abort_unless(DB::table('inventory_members')->where($scope)->where('user_id', $user)->where('state', 'active')->where('role', 'admin')->lockForUpdate()->first(), 403);
            DB::table('inventories')->where('workspace_id', $scope['workspace_id'])->where('id', $scope['inventory_id'])->lockForUpdate()->firstOrFail();
            $previous = DB::table('vault_monitors')->where($scope)->lockForUpdate()->first();
            $since = $previous && (bool) $previous->paused === $paused ? $previous->since : now()->timestamp;
            DB::table('vault_monitors')->updateOrInsert($scope, ['paused' => $paused, 'warning_mib' => $threshold, 'since' => $since]);
        });
    }

    public static function status(array $scope, $archives, $cycles, int $used): array
    {
        $settings = DB::table('vault_monitors')->where($scope)->first();
        $paused = (bool) ($settings->paused ?? false);
        $threshold = $settings->warning_mib ?? null;
        $now = now('Europe/Istanbul');
        $today = $now->toDateString();
        $last = DB::table('inventory_audit')->where($scope)->where('action', 'vault_auto')->latest('id')->first(['created_at', 'success']);
        $tracked = $archives->keyBy('reference');
        $expired = $archives->filter(fn ($a) => $a->bytes && $a->retain_until && $a->retain_until < $today);
        $expiredCount = $expired->count();
        $expiredBytes = $expired->sum('bytes');
        $disk = Storage::disk('local');
        $root = "backups/{$scope['workspace_id']}/{$scope['inventory_id']}";
        $unlisted = 0;
        foreach ($disk->files($root) as $file) {
            if (str_ends_with($file, '.bksafe') && ! $tracked->has(basename($file, '.bksafe'))) {
                $unlisted++;
                $used += $disk->size($file);
            }
        }
        $capacity = $threshold !== null && $used >= $threshold * 1048576;
        $missed = [];
        $since = $settings->since ?? null;
        if ($since === null && $cycles->isNotEmpty()) {
            $since = Carbon::parse($cycles->min('scheduled_on'), 'Europe/Istanbul')->endOfDay()->timestamp;
        }
        if (! $paused && $since !== null) {
            $cutoff = $now->copy()->subMinutes(15);
            $daily = $cutoff->copy()->startOfDay()->addHours(3);
            if ($daily->gt($cutoff)) {
                $daily->subDay();
            }
            $weekly = $cutoff->copy()->startOfWeek(0)->addHours(4);
            if ($weekly->gt($cutoff)) {
                $weekly->subWeek();
            }
            $monthly = $cutoff->copy()->startOfMonth()->addHours(4);
            if ($monthly->gt($cutoff)) {
                $monthly->subMonthNoOverflow();
            }
            foreach (compact('daily', 'weekly', 'monthly') as $cycle => $time) {
                if ($time->timestamp < $since) {
                    continue;
                }
                $date = $time->toDateString();
                $slot = $cycles->first(fn ($item) => $item->cycle === $cycle && $item->scheduled_on === $date);
                if (! $slot || ! $tracked->get($slot->reference)?->bytes) {
                    $missed[] = compact('cycle', 'date');
                }
            }
        }
        $monitoring = $since !== null && ! $paused;

        return compact('paused', 'monitoring', 'threshold', 'capacity', 'last', 'missed', 'expiredCount', 'expiredBytes', 'unlisted', 'used');
    }
}
