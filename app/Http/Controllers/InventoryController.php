<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController
{
    private function accessible(Request $request)
    {
        return InventoryAccess::memberships($request)
            ->join('inventories as i', function ($join) {
                $join->on('i.id', '=', 'm.inventory_id')->on('i.workspace_id', '=', 'm.workspace_id');
            })
            ->select('i.id', 'i.workspace_id', 'i.name', 'm.role', 'm.state', 'm.abilities');
    }

    public function index(Request $request)
    {
        if ($request->hasHeader('X-BK-Resume')) {
            $token = $request->header('X-CSRF-TOKEN');
            abort_unless(is_string($token) && hash_equals($request->session()->token(), $token), 419);
        }

        return response()->json($this->accessible($request)->orderBy('i.name')->get());
    }

    public function show(Request $request, int $workspace, int $inventory)
    {
        return response()->json($this->accessible($request)
            ->where('i.workspace_id', $workspace)->where('i.id', $inventory)->firstOrFail());
    }

    public function rename(Request $request, int $workspace, int $inventory)
    {
        return DB::transaction(function () use ($request, $workspace, $inventory) {
            $entry = $this->accessible($request)->where('i.workspace_id', $workspace)
                ->where('i.id', $inventory)->lockForUpdate()->firstOrFail();
            abort_unless(InventoryAccess::permits($entry, 'rename'), 403);
            $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
            DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)
                ->update(['name' => $data['name']]);
            DB::table('inventory_audit')->insert(['workspace_id' => $workspace, 'inventory_id' => $inventory,
                'actor_id' => $request->user()->id, 'action' => 'inventory_rename', 'success' => true]);

            return response()->noContent();
        });
    }
}
