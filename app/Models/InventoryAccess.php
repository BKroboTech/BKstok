<?php

namespace App\Models;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class InventoryAccess
{
    public const ACTIONS = ['product.create', 'product.edit', 'stock.in', 'stock.out', 'stock.transfer', 'stock.consume', 'stock.count', 'ai', 'report', 'export'];

    public static function memberships(Request $request)
    {
        return DB::table('inventory_members as m')
            ->where('m.user_id', $request->user()->id)
            ->where('m.state', 'active')
            ->when($request->session()->get('device_id'), fn ($q,$device) => $q->whereExists(
                fn ($grants) => $grants->selectRaw('1')->from('device_grants as dg')
                    ->where('dg.device_id', $device)->whereColumn('dg.workspace_id','m.workspace_id')
                    ->whereColumn('dg.inventory_id','m.inventory_id')->whereColumn('dg.user_id','m.user_id')
            ))
            ->where('m.valid_after', '<=', $request->session()->get('signed_at', 0))
            ->whereIn('m.role', ['admin', 'operator', 'viewer']);
    }

    public static function permits(object $member, string $action): bool
    {
        if ($member->state !== 'active' || ! in_array($action, [...self::ACTIONS, 'members', 'rename'], true)) {
            return false;
        }
        if ($member->role === 'admin') {
            return true;
        }

        return $member->role === 'operator' && in_array($action, self::ACTIONS, true)
            && in_array($action, json_decode($member->abilities ?? '[]', true), true);
    }
}
