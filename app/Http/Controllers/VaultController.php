<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\InventoryVault;
use App\Models\MediaArchive;
use App\Models\VaultMonitor;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class VaultController
{
    public function handle(Request $request, int $workspace, int $inventory)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $actor = InventoryAccess::memberships($request)->where($scope)->firstOrFail();
        $disk = Storage::disk('local');
        $root = "backups/$workspace/$inventory/";
        $action = $request->isMethodSafe() ? 'history' : $request->input('action');
        abort_unless(in_array($action, ['history', 'create', 'download', 'verify', 'upload', 'media', 'monitor'], true), 422);
        $success = false;
        $reference = null;
        try {
            abort_unless($actor->role === 'admin', 403);
            if ($action === 'history') {
                $history = DB::table('inventory_audit')->where($scope)->latest('id')->limit(50)->get();
                $archives = DB::table('inventory_audit')->where($scope)->whereIn('action', ['vault_create', 'vault_auto'])->where('success', true)->latest('id')->get(['reference', 'created_at']);
                $cycles = DB::table('vault_cycles')->where($scope)->get()->keyBy('reference');
                $used = 0;
                foreach ($archives as $a) {
                    $a->cycle = $cycles->get($a->reference)?->cycle;
                    $a->retain_until = $cycles->get($a->reference)?->retain_until;
                    $path = $root.$a->reference.'.bksafe';
                    $a->bytes = $disk->exists($path) ? $disk->size($path) : null;
                    $used += $a->bytes ?? 0;
                }
                $success = true;

                $limit = InventoryVault::LIMIT;
                $missing = $archives->filter(fn ($a) => ! $a->bytes)->count();
                $originals = (int) DB::table('media_files')->where($scope)->sum('bytes');
                $uploadLimit = min($limit, UploadedFile::getMaxFilesize());

                $monitor = VaultMonitor::status($scope, $archives, $cycles, $used);

                return response()->json(compact('monitor', 'history', 'archives', 'used', 'missing', 'limit', 'originals', 'uploadLimit'));
            }
            abort_unless($request->expectsJson() && is_string($request->current_password) && Hash::check($request->current_password, $request->user()->password), 403);
            if ($action === 'monitor') {
                $data = $request->validate(['paused' => 'required|boolean', 'warning_mib' => 'nullable|integer|min:1|max:1048576']);
                VaultMonitor::configure($scope, $actor->user_id, (bool) $data['paused'], $data['warning_mib'] ?? null);
                $success = true;

                return response()->noContent();
            }
            $vault = new InventoryVault($scope);
            if (in_array($action, ['verify', 'download'], true)) {
                $reference = $request->input('reference');
                abort_unless(is_string($reference) && Str::isUuid($reference), 422);
                DB::table('inventory_audit')->where($scope)->where('reference', $reference)->whereIn('action', ['vault_create', 'vault_auto'])->where('success', true)->firstOrFail();
                $path = $root.$reference.'.bksafe';
                abort_unless($disk->exists($path), 404);
                if ($action === 'download') {
                    $success = true;

                    return $disk->download($path, $reference.'.bksafe', ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
                }
            }
            $password = $request->input('backup_password');
            abort_unless(is_string($password) && mb_strlen($password) >= 16 && strlen($password) <= 256 && $password !== $request->current_password, 422, 'Ayrı bir yedek parolası girin.');
            if ($action === 'media') {
                abort_unless($request->boolean('confirmed') && $request->input('confirmation') === $password, 422);
                $response = MediaArchive::download($scope, $password);
                $success = true;

                return $response;
            }
            if ($action === 'create') {
                abort_unless($request->input('confirmation') === $password, 422, 'Yedek parolaları uyuşmuyor.');
                $reference = (string) Str::uuid();
                $result = $vault->create($password, $root.$reference.'.bksafe');
            } else {
                abort_unless($request->boolean('confirmed'), 422);
                if ($action === 'upload') {
                    $file = $request->file('archive');
                    abort_unless($file && $file->isValid() && $file->getSize() <= InventoryVault::LIMIT, 422);
                    $in = fopen($file->getRealPath(), 'rb');
                } else {
                    if (! isset($path)) {
                        abort(422);
                    }
                    $in = $disk->readStream($path);
                }
                abort_unless(is_resource($in), 422);
                try {
                    $result = $vault->restore($in, $password);
                } finally {
                    fclose($in);
                }
            }
            $success = true;

            return response()->json($result + compact('reference'));
        } finally {
            if (! $success || $action !== 'history') {
                DB::table('inventory_audit')->insert($scope + ['actor_id' => $actor->user_id, 'action' => 'vault_'.$action, 'success' => $success, 'reference' => is_string($reference) && Str::isUuid($reference) ? $reference : null]);
            }
        }
    }
}
