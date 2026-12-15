<?php

namespace App\Models;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SecurityEvents
{
    public static function record(Request $request, ?int $actor, int $status): void
    {
        $uri = $request->route()->uri();
        if ($request->isMethod('post') && in_array($uri, ['login', 'logout', 'reset', 'api/account'], true)) {
            $action = $uri === 'api/account' ? $request->input('action') : $uri;
            if ($uri === 'api/account' && in_array($action, ['recover_start', 'recover'], true)) {
                return;
            }
            if ($uri === 'login' && $request->has('recovery')) {
                $action = $request->input('recovery') === 'start' ? 'recover_start' : 'recover';
            }
            if (! in_array($action, ['renew', 'recover_start', 'recover', 'login', 'logout', 'reset', 'password', 'setup', 'enable', 'disable', 'pin', 'lock', 'unlock', 'terminate', 'untrust'], true)) {
                return;
            }
            $owner = in_array($uri, ['login', 'reset'], true) ? $request->attributes->get('event_owner') : $actor;
            if ($owner && $status !== 429) {
                DB::table('account_events')->insert(['user_id' => $owner, 'action' => $action, 'success' => $status >= 200 && ($status < 300 || ($uri === 'login' && $status === 302))]);
            }

            return;
        }

        if (! $actor || ! $request->route('inventory') || ! $request->route('workspace')) {
            return;
        }
        $resource = explode('/', $uri)[5] ?? '';
        if (in_array($resource, ['reports', 'vault'], true)) {
            return; // Recorded by the report and vault controllers.
        }
        $action = match (true) {
            $status === 403 => 'access_denied',
            $resource === 'media' && $request->route('variant') === 'original' && $status === 200 => 'media_original',
            default => null,
        };
        if ($action !== null) {
            $scope = ['workspace_id' => (int) $request->route('workspace'), 'inventory_id' => (int) $request->route('inventory')];
            if (InventoryAccess::memberships($request)->where($scope)->exists()) {
                DB::table('inventory_audit')->insert($scope + ['actor_id' => $actor, 'action' => $action, 'success' => $status < 300]);
            }
        }
    }
}
