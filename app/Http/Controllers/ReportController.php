<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\ReportFile;
use App\Models\StockMath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReportController
{
    public function handle(Request $request, int $workspace, int $inventory)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $actor = InventoryAccess::memberships($request)->where($scope)->firstOrFail();
        $format = $request->query('format');
        $export = InventoryAccess::permits($actor, 'export');
        $allowed = InventoryAccess::permits($actor, 'report') && (! $format || $export);
        $audit = $scope + ['actor_id' => $actor->user_id, 'action' => $format ? 'report_export' : 'report'];
        if (! $allowed) {
            DB::table('inventory_audit')->insert($audit + ['success' => false]);
            abort(403);
        }
        $request->validate(['format' => 'sometimes|in:csv,json,xlsx', 'category' => 'sometimes|integer|min:1']);

        return DB::transaction(function () use ($request, $actor, $scope, $export, $format, $audit) {
            [$products,$categories] = ProductController::visible($scope, $actor);
            $admin = $actor->role === 'admin';
            if ($request->has('category')) {
                $id = $request->integer('category');
                abort_unless($categories->has($id), 404);
                $products->where('category_id', $id);
            }
            $items = $products->where('status', 'active')->orderBy('number')->get(['id', 'category_id', 'name', 'number', 'unit']);
            $load = fn ($table) => DB::table($table)->where($scope)->whereIn('product_id', $items->pluck('id'));
            $balances = $load('stock_balances')->get()->groupBy('product_id');
            $rules = $load('stock_rules')->get()->keyBy('product_id');
            $prices = $admin ? $load('purchases')->orderByDesc('purchased_on')->orderByDesc('id')->get(['product_id', 'unit_price', 'currency', 'purchased_on'])->unique('product_id')->keyBy('product_id') : collect();
            $rows = [];
            $totals = [];
            $missing = 0;
            foreach ($items as $item) {
                $stock = StockMath::totals($balances->get($item->id, []), $rules->get($item->id));
                $row = ['code' => 'U'.str_pad($item->number, 5, '0', STR_PAD_LEFT), 'name' => $item->name, 'category' => $categories[$item->category_id]['path'], 'unit' => $item->unit] + $stock;
                if ($admin) {
                    $price = $prices->get($item->id);
                    $value = $price ? bcmul($stock['owned'], (string) $price->unit_price, 8) : null;
                    $row += ['unit_price' => $price?->unit_price, 'currency' => $price?->currency, 'purchased_on' => $price?->purchased_on, 'valuation' => $value];
                    if ($price) {
                        $totals[$price->currency] = bcadd($totals[$price->currency] ?? '0', $value, 8);
                    } else {
                        $missing++;
                    }
                }
                $rows[] = $row;
            }
            $response = $format ? ReportFile::download($format, $rows) : response()->json(['admin' => $admin, 'export' => $export, 'rows' => $rows, 'totals' => $totals, 'missing' => $missing, 'categories' => $categories->map(fn ($c) => ['id' => $c['id'], 'path' => $c['path']])->values()]);
            DB::table('inventory_audit')->insert($audit + ['success' => true]);

            return $response;
        });
    }
}
