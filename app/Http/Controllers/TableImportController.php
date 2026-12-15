<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\ProductTable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TableImportController
{
    private const FIELDS = ['name', 'category', 'unit', 'tracking', 'kind', 'brand', 'manufacturer', 'model', 'mpn', 'barcode', 'summary', 'description'];

    private function keys(array $item): array
    {
        $fold = static fn ($value) => mb_strtolower(strtr(trim((string) $value), ['İ' => 'i', 'I' => 'ı']));
        $keys = ['name:'.json_encode(array_map($fold, [$item['name'], $item['brand'] ?? '', $item['model'] ?? '']))];
        foreach (['barcode', 'mpn'] as $field) {
            if (($item[$field] ?? '') !== '') {
                $keys[] = $field.':'.$fold($item[$field]);
            }
        }

        return $keys;
    }

    public function handle(Request $request, int $workspace, int $inventory, ProductController $products)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $member = InventoryAccess::memberships($request)->where($scope);
        abort_unless(InventoryAccess::permits((clone $member)->firstOrFail(), 'product.create'), 403);
        $request->validate(['file' => 'required|file|max:1024', 'action' => 'required|in:inspect,preview,confirm']);
        $file = $request->file('file');
        [$headers, $rows] = ProductTable::read($file);
        if ($request->action === 'inspect') {
            return response()->json(['headers' => $headers, 'count' => count($rows), 'sample' => $rows[0]]);
        }
        $input = $request->validate([
            'map' => 'required|array:'.implode(',', self::FIELDS),
            'map.name' => 'required|integer',
            'map.*' => 'integer|distinct|min:0|max:'.(count($headers) - 1),
            'category_id' => 'nullable|integer|min:1',
            'kind' => 'required|in:asset,consumable',
        ]);
        $confirm = $request->action === 'confirm';
        $proof = null;
        if ($confirm) {
            $request->validate(['approved' => 'required|accepted', 'token' => 'required|string|max:2048']);
            try {
                $proof = json_decode(Crypt::decryptString($request->token), true);
            } catch (DecryptException) {
                abort(409);
            }
            abort_unless(is_array($proof) && ($proof['expires'] ?? 0) >= time() && isset($proof['id'], $proof['hash']), 409);
        }
        $digest = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($member, $scope, $rows, $input, $products, $confirm, $proof, $digest) {
            $actor = (clone $member)->lockForUpdate()->firstOrFail();
            abort_unless(InventoryAccess::permits($actor, 'product.create'), 403);
            if ($confirm) {
                DB::table('inventories')->where('workspace_id', $scope['workspace_id'])->where('id', $scope['inventory_id'])->lockForUpdate()->firstOrFail();
            }
            [$visible, $categories] = ProductController::visible($scope, $actor);
            $paths = $categories->groupBy('path');
            $seen = [];
            foreach ($visible->select(['name', 'brand', 'model', 'barcode', 'mpn'])->cursor() as $existing) {
                foreach ($this->keys((array) $existing) as $key) {
                    $seen[$key] = 'Envanterde eşleşen ürün var.';
                }
            }
            $preview = [];
            $valid = [];
            foreach ($rows as $i => $row) {
                $item = [];
                foreach ($input['map'] as $field => $column) {
                    $item[$field] = trim($row[$column]);
                }
                $path = $item['category'] ?? '';
                $group = $paths->get($path);
                $category = $path === '' ? $categories->get((int) ($input['category_id'] ?? 0)) : ($group?->count() === 1 ? $group->first() : null);
                $item['category'] = $category['path'] ?? $path;
                $item['category_id'] = $category['id'] ?? null;
                if (($item['unit'] ?? '') === '') {
                    $item['unit'] = 'adet';
                }
                if (($item['tracking'] ?? '') === '') {
                    $item['tracking'] = $item['unit'] === 'adet' ? 'quantity' : 'measure';
                }
                if (($item['kind'] ?? '') === '') {
                    $item['kind'] = $input['kind'];
                }
                $errors = [];
                if (! $category) {
                    $errors[] = 'Kategori yolu eşleşmedi veya kategori seçilmedi.';
                } else {
                    try {
                        $body = $item + ['status' => 'draft', 'tags' => [], 'values' => [], 'custom' => []];
                        $valid[$i] = $products->validateProduct(Request::create('/', 'POST', $body), $categories, null, $actor->role === 'admin');
                    } catch (ValidationException $e) {
                        $errors[] = 'Geçersiz alanlar: '.implode(', ', array_keys($e->errors()));
                    }
                }
                foreach ($this->keys($item) as $key) {
                    if (isset($seen[$key])) {
                        $errors[] = $seen[$key];
                    } else {
                        $seen[$key] = 'Dosyada tekrar, kayıt '.($i + 1).'.';
                    }
                }
                if ($errors) {
                    unset($valid[$i]);
                }
                $preview[] = ['record' => $i + 1, 'item' => $item, 'errors' => array_values(array_unique($errors))];
            }
            $hash = hash('sha256', json_encode([$scope, $actor->user_id, $digest, $input, $preview, $valid], JSON_THROW_ON_ERROR));
            $clean = count($valid) === count($rows);
            if (! $confirm) {
                $token = $clean ? Crypt::encryptString(json_encode(['hash' => $hash, 'expires' => time() + 900, 'id' => (string) Str::uuid()])) : null;

                return response()->json(['rows' => $preview, 'token' => $token]);
            }
            abort_unless($clean && hash_equals($proof['hash'], $hash), 409);
            abort_if(DB::table('product_events')->where($scope)->where('request_id', $proof['id'])->exists(), 409);
            foreach ($valid as $i => $data) {
                $id = $products->insertProduct($scope, $data, $actor->user_id);
                DB::table('product_events')->insert($scope + ['product_id' => $id, 'actor_id' => $actor->user_id, 'action' => 'create', 'changed' => '[]', 'request_id' => $i === 0 ? $proof['id'] : (string) Str::uuid(), 'fingerprint' => $hash]);
            }

            DB::table('inventory_audit')->insert($scope + ['actor_id' => $actor->user_id, 'action' => 'table_import', 'success' => true]);

            return response()->json(['created' => count($valid)], 201);
        }, 3);
    }
}
