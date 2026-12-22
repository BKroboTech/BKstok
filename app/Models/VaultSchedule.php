<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class VaultSchedule
{
    public static function due(Carbon $time): array
    {
        $date = $time->copy()->timezone('Europe/Istanbul');
        $cycles = [];
        if ($date->hour >= 3) {
            $cycles['daily'] = $date->copy()->addDays(30);
        }
        if ($date->hour >= 4 && $date->isSunday()) {
            $cycles['weekly'] = $date->copy()->addWeeks(8);
        }
        if ($date->hour >= 4 && $date->day === 1) {
            $cycles['monthly'] = $date->copy()->addMonthsNoOverflow(12);
        }

        return $cycles;
    }

    public static function run(array $plan, Carbon $time): void
    {
        foreach (['workspace_id', 'inventory_id', 'actor_id'] as $field) {
            abort_unless(is_int($plan[$field] ?? null) && $plan[$field] > 0, 422);
        }
        $scope = ['workspace_id' => $plan['workspace_id'], 'inventory_id' => $plan['inventory_id']];
        $actor = $plan['actor_id'];
        $password = $plan['password'] ?? null;
        foreach (self::due($time) as $cycle => $expiry) {
            $slot = $scope + ['cycle' => $cycle, 'scheduled_on' => $time->copy()->timezone('Europe/Istanbul')->toDateString()];
            $audit = $scope + ['actor_id' => $actor, 'action' => 'vault_auto'];
            $reference = (string) Str::uuid();
            $path = "backups/{$scope['workspace_id']}/{$scope['inventory_id']}/$reference.bksafe";
            $disk = Storage::disk('local');
            $started = false;
            try {
                DB::transaction(function () use ($actor, $scope, $slot, $password, $expiry, $audit, $reference, $path, $disk, &$started) {
                    DB::table('users')->where('id', $actor)->where('active', true)->lockForUpdate()->firstOrFail();
                    DB::table('inventory_members')->where($scope)->where('user_id', $actor)->where('role', 'admin')->where('state', 'active')->lockForUpdate()->firstOrFail();
                    DB::table('inventories')->where('workspace_id', $scope['workspace_id'])->where('id', $scope['inventory_id'])->lockForUpdate()->firstOrFail();
                    if (DB::table('vault_monitors')->where($scope)->lockForUpdate()->value('paused')) {
                        return;
                    }
                    if (DB::table('vault_cycles')->where($slot)->lockForUpdate()->exists()) {
                        return;
                    }
                    $started = true;
                    abort_unless(is_string($password) && preg_match('/^[A-Za-z0-9_-]{32,128}$/D', $password), 422);
                    abort_if(Hash::check($password, DB::table('users')->where('id', $actor)->value('password')), 422);
                    DB::table('vault_cycles')->insert($slot + ['reference' => $reference, 'retain_until' => $expiry->toDateString()]);
                    $vault = new InventoryVault($scope);
                    $summary = $vault->create($password, $path);
                    $input = $disk->readStream($path);
                    abort_unless(is_resource($input), 500);
                    try {
                        $verified = $vault->restore($input, $password);
                        abort_unless($verified['rows'] === $summary['rows'] && $verified['files'] === $summary['files'], 500);
                    } finally {
                        fclose($input);
                    }
                    DB::table('inventory_audit')->insert($audit + ['reference' => $reference, 'success' => true]);
                });
            } catch (\Throwable $error) {
                if ($started) {
                    DB::table('inventory_audit')->insert($audit + ['success' => false]);
                }
                throw $error;
            }
        }

        if (($plan['remote'] ?? false) === true) {
            VaultReplica::sync($scope, $actor, $time);
        }
    }
}
