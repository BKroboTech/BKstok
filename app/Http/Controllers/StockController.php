<?php

namespace App\Http\Controllers;

use App\Domain\Stock\Ledger;
use App\Models\InventoryAccess;
use App\Models\InventoryTree;
use App\Models\StockMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockController
{
    private const PERMISSIONS = ['project' => null, 'reserve' => null, 'release' => null, 'use_reserved' => null, 'lend' => null, 'return' => null, 'maintenance' => null, 'calibration' => null, 'initial' => 'stock.in', 'in' => 'stock.in', 'out' => 'stock.out', 'transfer' => 'stock.transfer',
        'consume' => 'stock.consume', 'count' => 'stock.count', 'fault' => 'stock.out', 'repair' => 'stock.in',
        'purchase' => null, 'sale' => null, 'donation' => null, 'loss' => null, 'scrap' => null, 'approve' => null, 'reject' => null, 'rules' => null, 'reverse' => null];

    public function handle(Request $request, int $workspace, int $inventory)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];

        return DB::transaction(function () use ($request, $scope, $workspace, $inventory) {
            $write = ! $request->isMethodSafe();
            $members = InventoryAccess::memberships($request)->where($scope);
            $actor = ($write ? $members->lockForUpdate() : $members)->firstOrFail();
            $admin = $actor->role === 'admin';
            $actions = [];
            foreach (self::PERMISSIONS as $action => $permission) {
                if ($admin || ($permission && InventoryAccess::permits($actor, $permission))) {
                    $actions[] = $action;
                }
            }
            if ($write) {
                abort_unless($actions, 403);
                DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
            }
            $tree = fn ($table) => collect((new InventoryTree($scope, $table))->listing($actor))->where('archived', false)->keyBy('id');
            $categories = $tree('categories');
            $locations = $tree('locations');
            $query = DB::table('products')->where($scope)->where('status', 'active')->whereIn('category_id', $categories->keys());
            if (! $admin) {
                foreach (['product_instances', 'product_locations'] as $table) {
                    $query->whereNotIn('id', DB::table($table)->where($scope)->whereNotIn('location_id', $locations->keys())->select('product_id'));
                }
            }
            if (! $write) {
                $products = $query->orderBy('name')->get(['id', 'name', 'number', 'tracking', 'kind', 'unit']);
                $ids = $products->pluck('id');
                $load = fn ($table) => DB::table($table)->where($scope)->whereIn('product_id', $ids);
                $balances = $load('stock_balances')->whereIn('location_id', $locations->keys())->get()->groupBy('product_id');
                $rules = $load('stock_rules')->get()->keyBy('product_id');
                $visibleHistory = fn () => $load('stock_movements')->where(fn ($q) => $q->whereNull('source_id')->orWhereIn('source_id', $locations->keys()))
                    ->where(fn ($q) => $q->whereNull('destination_id')->orWhereIn('destination_id', $locations->keys()));
                if ($request->boolean('overview')) {
                    $now = now('Europe/Istanbul');
                    $start = $now->copy()->startOfMonth()->subMonths(5);
                    $trend = ($admin || $actions) ? $visibleHistory()
                        ->where('created_at', '>=', $start->toDateTimeString())
                        ->where('created_at', '<', $start->copy()->addMonths(6)->toDateTimeString())
                        ->selectRaw('SUBSTR(created_at, 1, 7) AS period_key, COUNT(*) AS movements')
                        ->groupBy('period_key')->pluck('movements', 'period_key') : [];
                    MediaController::attachCovers($scope, $products);
                    foreach ($products as $p) {
                        $p->code = 'U'.str_pad($p->number, 5, '0', STR_PAD_LEFT);
                        $slots = $balances->get($p->id, collect());
                        $p->totals = StockMath::totals($slots, $rules->get($p->id));
                        $p->balances = $slots->map(fn ($slot) => ['location_id' => $slot->location_id])->values();
                        unset($p->number,$p->tracking,$p->kind);
                    }

                    return response()->json(compact('products', 'actions', 'admin') + [
                        'trend' => (object) $trend, 'today' => $now->toDateString(),
                        'locations' => $locations->map(fn ($l) => ['id' => $l['id'], 'path' => $l['path']])->values(),
                    ]);
                }
                $devices = $load('product_instances')->get(['product_id', 'id', 'number', 'serial', 'location_id'])->groupBy('product_id');
                $cutoffs = $load('stock_movements')->selectRaw('product_id, MAX(number) as cutoff')->groupBy('product_id')->pluck('cutoff', 'product_id');
                $purchases = $admin ? $load('purchases')->whereNotIn('id', $load('stock_movements')->whereNotNull('purchase_id')->select('purchase_id'))
                    ->get(['id', 'product_id', 'quantity', 'supplier', 'purchased_on'])->groupBy('product_id') : collect();
                MediaController::attachCovers($scope, $products);
                foreach ($products as $p) {
                    $p->code = 'U'.str_pad($p->number, 5, '0', STR_PAD_LEFT);
                    $p->balances = $balances->get($p->id, []);
                    $p->rules = $rules->get($p->id);
                    $p->totals = StockMath::totals($p->balances, $p->rules);
                    $p->devices = $devices->get($p->id, []);
                    $p->purchases = $purchases->get($p->id, []);
                    $p->cutoff = $cutoffs->get($p->id, 0);
                }
                $history = [];
                $counts = [];
                if ($admin || $actions) {
                    $history = $visibleHistory();
                    if (! $admin) {
                        $history->select(['id', 'product_id', 'number', 'action', 'quantity', 'unit', 'created_at', 'source_id', 'destination_id', 'device_id']);
                    }
                    $history = $history->orderByDesc('number')->get();
                }
                if (in_array('count', $actions, true)) {
                    $counts = $load('stock_counts')->whereIn('location_id', $locations->keys());
                    if (! $admin) {
                        $counts->where('actor_id', $actor->user_id);
                    }
                    $counts = $counts->orderByDesc('number')->get();
                }

                $extra = [];
                if ($admin) {
                    $extra['today'] = now('Europe/Istanbul')->toDateString();
                    $extra['projects'] = DB::table('projects')->where($scope)->orderBy('number')->get();
                    $extra['assignments'] = $load('stock_assignments')->orderByDesc('id')->get();
                    $extra['services'] = $load('service_records')->orderByDesc('performed_on')->get();
                    $extra['events'] = $load('assignment_events')->pluck('assignment_id', 'movement_id');
                    $extra['photos'] = DB::table('media_files')->where($scope)->where('mime', 'like', 'image/%')->where(function ($q) use ($ids, $devices) {
                        $q->where(fn ($q) => $q->where('subject', 'product')->whereIn('subject_id', $ids))->orWhere(fn ($q) => $q->where('subject', 'device')->whereIn('subject_id', $devices->flatten()->pluck('id')));
                    })->get(['id', 'subject', 'subject_id', 'name']);
                }

                return response()->json($extra + compact('products', 'actions', 'history', 'counts', 'admin') + ['locations' => $locations->values()]);
            }

            $data = $request->validate([
                'request_id' => 'required|uuid', 'lines' => 'required|array|list|min:1|max:100',
                'lines.*.action' => ['required', Rule::in(array_keys(self::PERMISSIONS))],
                'lines.*.product_id' => 'required|integer|min:1',
                'lines.*.reason' => 'required|string|max:255', 'lines.*.document' => 'nullable|string|max:120',
                'lines.*.quantity' => 'nullable|string|max:20', 'lines.*.unit' => 'nullable|string|max:24',
                'lines.*.project_id' => 'nullable|integer|min:1', 'lines.*.assignment_id' => 'nullable|integer|min:1',
                'lines.*.borrower' => 'nullable|string|max:150', 'lines.*.due_on' => 'nullable|date_format:Y-m-d',
                'lines.*.performed_on' => 'nullable|date_format:Y-m-d', 'lines.*.photo_id' => 'nullable|uuid',
                'lines.*.bucket' => 'nullable|in:available,faulty',
                'lines.*.location_id' => 'nullable|integer|min:1', 'lines.*.destination_id' => 'nullable|integer|min:1',
                'lines.*.device_id' => 'nullable|integer|min:1', 'lines.*.purchase_id' => 'nullable|integer|min:1',
                'lines.*.cutoff' => 'nullable|integer|min:0', 'lines.*.count_id' => 'nullable|integer|min:1', 'lines.*.movement_id' => 'nullable|integer|min:1',
                'lines.*.critical' => 'nullable|string|max:20', 'lines.*.minimum' => 'nullable|string|max:20', 'lines.*.maximum' => 'nullable|string|max:20',
                'lines.*.target' => 'nullable|string|max:20', 'lines.*.pack_size' => 'nullable|string|max:20',
            ]);
            $products = $query->whereIn('id', array_column($data['lines'], 'product_id'))->get()->keyBy('id');
            foreach ($data['lines'] as $line) {
                abort_unless(in_array($line['action'], $actions, true), 403);
                abort_unless($products->has($line['product_id']), 404);
            }
            $key = $scope + ['request_id' => $data['request_id']];
            $hash = hash('sha256', json_encode([$actor->user_id, $data['lines']], JSON_THROW_ON_ERROR));
            $existing = DB::table('stock_requests')->where($key)->first();
            if ($existing) {
                abort_unless(hash_equals($existing->fingerprint, $hash), 409);

                return response()->noContent();
            }
            DB::table('stock_requests')->insert($key + ['actor_id' => $actor->user_id, 'fingerprint' => $hash]);
            foreach ($data['lines'] as $line) {
                $ledger = new Ledger($scope, $products->get($line['product_id']), $locations, $actor->user_id, $data['request_id']);
                $ledger->apply($line);
            }

            return response()->noContent();
        }, 3);
    }
}
