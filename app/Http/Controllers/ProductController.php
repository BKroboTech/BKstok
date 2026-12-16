<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\InventoryTree;
use App\Models\ProductFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController
{
    private const PHYSICAL = ['sealed', 'new', 'used', 'worn', 'damaged', 'scrap'];

    private const WORKING = ['working', 'partial', 'faulty', 'untested', 'repair', 'na'];

    public static function visible(array $scope, object $actor): array
    {
        $admin = $actor->role === 'admin';
        $edit = InventoryAccess::permits($actor, 'product.edit');
        $create = InventoryAccess::permits($actor, 'product.create');
        $visible = fn ($table) => collect((new InventoryTree($scope, $table))->listing($actor))->where('archived', false)->keyBy('id');
        $categories = $visible('categories');
        $locations = $visible('locations');
        $query = DB::table('products')->where($scope)->whereIn('category_id', $categories->keys());
        if (! $admin) {
            $query->where('status', '!=', 'archived');
            if (! $edit && ! $create) {
                $query->where('status', 'active');
            }
            foreach (['product_locations', 'product_instances'] as $table) {
                $query->whereNotIn('id', DB::table($table)->where($scope)->whereNotIn('location_id', $locations->keys())->select('product_id'));
            }
        }

        return [$query, $categories, $locations];
    }

    public function handle(Request $request, int $workspace, int $inventory, ?int $product = null)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];

        return DB::transaction(function () use ($request, $scope, $workspace, $inventory, $product) {
            $write = ! $request->isMethodSafe();
            $members = InventoryAccess::memberships($request)->where($scope);
            $actor = ($write ? $members->lockForUpdate() : $members)->firstOrFail();
            $admin = $actor->role === 'admin';
            $create = InventoryAccess::permits($actor, 'product.create');
            $edit = InventoryAccess::permits($actor, 'product.edit');
            if ($write) {
                abort_unless($product ? $edit : $create, 403);
                DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
            }
            [$query,$categories,$locations] = self::visible($scope, $actor);
            $row = $product ? $query->where('id', $product)->firstOrFail() : null;
            if (! $write) {
                if ($row) {
                    return response()->json($this->detail($scope, $row, $admin));
                }
                $items = $query->orderByDesc('id')->get(['id', 'number', 'name', 'category_id', 'kind', 'tracking', 'status', 'brand', 'manufacturer', 'model', 'mpn', 'barcode', 'tags', 'attributes', 'unit']);
                $links = DB::table('product_locations')->where($scope)->whereIn('location_id', $locations->keys())
                    ->whereIn('product_id', $items->pluck('id'))->get(['product_id', 'location_id'])->groupBy('product_id');
                foreach ($items as $item) {
                    $item->location_ids = $links->get($item->id, collect())->pluck('location_id')->all();
                }
                MediaController::attachCovers($scope, $items);
                foreach ($items as $item) {
                    $this->decode($item);
                }

                return response()->json(['items' => $items, 'categories' => $categories->values(), 'locations' => $locations->values(), 'admin' => $admin, 'create' => $create, 'edit' => $edit, 'ai' => InventoryAccess::permits($actor, 'ai') && $create, 'export' => InventoryAccess::permits($actor, 'export')]);
            }
            $requestId = $request->validate(['request_id' => 'required|uuid'])['request_id'];
            $hash = hash('sha256', json_encode([$actor->user_id, $product, $request->except('_token')]));
            $event = DB::table('product_events')->where($scope)->where('request_id', $requestId)->first();
            if ($event) {
                abort_unless(hash_equals($event->fingerprint, $hash), 409);
                $query->where('id', $event->product_id)->firstOrFail();

                return response()->json(['id' => $event->product_id]);
            }
            $review = null;
            if ($request->has('import_id')) {
                abort_unless(! $row && InventoryAccess::permits($actor, 'ai'), 403);
                $approval = $request->validate(['import_id' => 'required|uuid', 'approved' => 'required|accepted', 'selected' => 'present|array|list|max:50', 'selected.*' => 'integer|min:0|distinct', 'status' => 'required|in:draft']);
                $review = DB::table('import_reviews')->where($scope)->where('created_by', $actor->user_id)->where('id', $approval['import_id'])->lockForUpdate()->firstOrFail();
                abort_unless($review->state === 'pending', 409);
                $attrs = json_decode($review->payload, true)['product']['attributes'];
                foreach ($approval['selected'] as $i) {
                    InventoryTree::ensure(isset($attrs[$i]) && $attrs[$i]['value'] !== null && ! in_array($attrs[$i]['verification'], ['unknown', 'conflicting', 'ai_estimate'], true), 'Belirsiz veya doğrulanmamış alan yalnızca inceleme kaydında kalır.');
                }
            }
            $action = $row ? $request->validate(['action' => 'required|in:save,archive,restore,device,condition,purchase'])['action'] : 'create';
            if ($row) {
                abort_unless($row->version === $request->integer('version'), 409);
                abort_unless(($row->status === 'archived') === ($action === 'restore'), 409);
            }
            $live = [];
            if ($row) {
                $live = DB::table('stock_balances')->where($scope)->where('product_id', $product)
                    ->where(fn ($q) => $q->where('available', '>', 0)->orWhere('faulty', '>', 0)->orWhere('reserved', '>', 0)->orWhere('loaned', '>', 0))
                    ->pluck('location_id')->all();
                InventoryTree::ensure(! $live || $action !== 'archive', 'Stoklu ürün arşivlenemez.');
            }
            $changed = [];
            $key = $scope + ['product_id' => $product];
            if ($action === 'purchase') {
                abort_unless($admin, 403);
                $this->purchase($request, $key, $row, $actor->user_id);
            } elseif ($action === 'device') {
                $this->device($request, $key, $row, $locations);
            } elseif ($action === 'condition') {
                $device = $request->validate(['device_id' => 'required|integer|min:1', 'physical' => ['required', Rule::in(self::PHYSICAL)], 'working' => ['required', Rule::in(self::WORKING)]]);
                $instance = DB::table('product_instances')->where($key)->where('id', $device['device_id']);
                $before = $instance->firstOrFail();
                $changed = ['U'.str_pad($row->number, 5, '0', STR_PAD_LEFT).'-'.str_pad($before->number, 3, '0', STR_PAD_LEFT)];
                foreach (['physical', 'working'] as $field) {
                    if ($device[$field] !== $before->$field) {
                        $changed[] = $field;
                    }
                }
                InventoryTree::ensure(count($changed) > 1, 'Cihaz durumunda değişiklik yok.');
                $instance->update(['physical' => $device['physical'], 'working' => $device['working']]);
            } elseif (in_array($action, ['archive', 'restore'])) {
                abort_unless($admin, 403);
                $status = $action === 'archive' ? 'archived' : 'draft';
                $query->update(['status' => $status]);
                $changed = ['status'];
            } else {
                if ($review) {
                    $category = $categories->get($request->integer('category_id'));
                    InventoryTree::ensure((bool) $category, 'Kategori seçin.');
                    $template = array_column($category['effective'], null, 'key');
                    $values = [];
                    $custom = [];
                    foreach ($approval['selected'] as $i) {
                        $a = $attrs[$i];
                        $k = $a['name'];
                        $v = $a['value'];
                        $unit = $a['unit'] ?? null;
                        if (isset($template[$k])) {
                            InventoryTree::ensure(($template[$k]['unit'] ?? null) === $unit, 'Teknik alan birimi eşleşmiyor.');
                        } else {
                            $k = 'import_'.$i;
                            while (isset($template[$k])) {
                                $k .= '_';
                            }
                            $custom[] = ['key' => $k, 'label' => $a['name'], 'type' => $unit ? 'quantity' : 'text', 'unit' => $unit];
                            if (is_array($v)) {
                                $v = json_encode($v, JSON_UNESCAPED_UNICODE);
                            }
                        }
                        $values[$k] = is_array($v) ? $v : (is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v);
                    }
                    $request->merge(['custom' => $custom, 'values' => $values, 'location_ids' => []]);
                }
                $data = $this->validateProduct($request, $categories, $row, $admin);
                $ids = $request->validate(['location_ids' => 'present|array|list|max:500', 'location_ids.*' => 'required|integer|min:1|distinct'])['location_ids'];
                InventoryTree::ensure(! array_diff($ids, $locations->keys()->all()), 'Konum seçimini kontrol edin.');
                InventoryTree::ensure(! $ids || $data['tracking'] !== 'individual', 'Bireysel konum cihazda tanımlanır.');
                if ($row) {
                    InventoryTree::ensure(! $live || ($data['status'] === 'active' && ($row->tracking === 'individual' || ! array_diff($live, $ids))), 'Stoklu ürünü pasifleştiremez veya dolu konumu çıkaramazsınız.');
                    foreach ($data as $k => $v) {
                        if ((string) $row->$k !== (string) $v) {
                            $changed[] = $k;
                        }
                    }
                    $oldIds = DB::table('product_locations')->where($key)->orderBy('location_id')->pluck('location_id')->all();
                    $ids = array_map('intval', $ids);
                    sort($ids);
                    if ($ids !== $oldIds) {
                        $changed[] = 'location_ids';
                    }
                    $query->update($data);
                    DB::table('product_locations')->where($key)->delete();
                } else {
                    $product = $this->insertProduct($scope, $data, $actor->user_id);
                    $key['product_id'] = $product;
                    if ($review) {
                        DB::table('import_reviews')->where($scope)->where('id', $review->id)->update(['state' => 'approved', 'product_id' => $product, 'accepted' => json_encode($approval['selected']), 'updated_at' => now()]);
                    }
                }
                foreach ($ids as $id) {
                    DB::table('product_locations')->insert($key + ['location_id' => $id]);
                }
            }
            if ($row) {
                DB::table('products')->where($scope)->where('id', $product)->increment('version', 1, ['updated_at' => now()]);
            }
            DB::table('product_events')->insert($key + ['actor_id' => $actor->user_id, 'action' => $action, 'changed' => json_encode($changed), 'request_id' => $requestId, 'fingerprint' => $hash]);

            return response()->json(['id' => $product]);
        }, 3);
    }

    private function decode(object $row): void
    {
        $row->code = 'U'.str_pad((string) $row->number, 5, '0', STR_PAD_LEFT);
        $row->attributes = json_decode($row->attributes, true);
        $row->tags = json_decode($row->tags, true);
    }

    private function detail(array $scope, object $row, bool $admin): object
    {
        $this->decode($row);
        $key = $scope + ['product_id' => $row->id];
        $row->location_ids = DB::table('product_locations')->where($key)->pluck('location_id');
        $row->devices = DB::table('product_instances')->where($key)->orderBy('number')->get(['id', 'number', 'uuid', 'location_id', 'serial', 'physical', 'working']);
        foreach ($row->devices as $device) {
            $device->code = $row->code.'-'.str_pad((string) $device->number, 3, '0', STR_PAD_LEFT);
        }
        if ($admin) {
            $row->purchases = DB::table('purchases')->where($key)->orderByDesc('purchased_on')->orderByDesc('id')->get();
            $row->history = DB::table('product_events as e')->join('users as u', 'u.id', '=', 'e.actor_id')->where($key)
                ->orderByDesc('e.id')->get(['e.id', 'u.username', 'e.action', 'e.changed', 'e.created_at']);
        } else {
            unset($row->notes,$row->created_by);
        }

        return $row;
    }

    // Both callers hold the inventory lock and validate the complete payload first.
    public function insertProduct(array $scope, array $data, int $actor): int
    {
        $data += ['uuid' => (string) Str::uuid(), 'number' => 1 + (int) DB::table('products')->where($scope)->max('number'),
            'created_by' => $actor, 'created_at' => now(), 'updated_at' => now()];

        return DB::table('products')->insertGetId($scope + $data);
    }

    public function validateProduct(Request $request, $categories, ?object $row, bool $admin): array
    {
        $rules = ['name' => 'required|string|max:180', 'category_id' => 'required|integer|min:1', 'kind' => 'required|in:asset,consumable',
            'tracking' => 'required|in:quantity,measure,individual', 'unit' => 'required|string|max:24',
            'status' => 'required|in:draft,pending,active', 'physical' => ['nullable', Rule::in(self::PHYSICAL)],
            'working' => ['nullable', Rule::in(self::WORKING)], 'description' => 'nullable|string|max:8000',
            'tags' => 'present|array|list|max:50', 'tags.*' => 'required|string|distinct:ignore_case|max:50',
            'values' => 'present|array|max:500', 'custom' => 'present|array|list|max:50',
            'notes' => $admin ? 'nullable|string|max:8000' : 'prohibited'];
        foreach (['brand', 'manufacturer', 'model', 'mpn', 'barcode', 'summary'] as $name) {
            $rules[$name] = 'nullable|string|max:255';
        }
        $data = $request->validate($rules);
        if (! $admin) {
            unset($data['notes']);
        }
        if (! $admin && ($row?->status === 'active' || $data['status'] === 'active')) {
            abort_unless($data['status'] === $row?->status, 403);
        }
        $category = $categories->get($data['category_id']);
        abort_unless($category, 404);
        InventoryTree::ensure($data['tracking'] === 'measure' || $data['unit'] === 'adet', 'Adet ve bireysel takipte birim adet olmalıdır.');
        if ($row) {
            InventoryTree::ensure($row->tracking === $data['tracking'] && $row->unit === $data['unit'], 'Takip tipi ve birim oluşturulduktan sonra değiştirilemez.');
        }
        $data['attributes'] = ProductFields::prepare($category['effective'], $data['values'], $data['custom']);
        $data['tags'] = json_encode($data['tags']);
        unset($data['values'],$data['custom']);

        return $data;
    }

    private function device(Request $request, array $key, object $row, $locations): void
    {
        InventoryTree::ensure($row->tracking === 'individual', 'Yalnızca bireysel ürüne cihaz eklenebilir.');
        $data = $request->validate(['serial' => 'required|string|max:120', 'location_id' => 'required|integer|min:1',
            'physical' => ['required', Rule::in(self::PHYSICAL)], 'working' => ['required', Rule::in(self::WORKING)]]);
        abort_unless($locations->has($data['location_id']), 404);
        $devices = DB::table('product_instances')->where($key);
        InventoryTree::ensure(! (clone $devices)->where('serial', $data['serial'])->exists(), 'Bu seri numarası ürüne kayıtlı.');
        $number = 1 + (int) $devices->max('number');
        DB::table('product_instances')->insert($key + $data + ['number' => $number, 'uuid' => (string) Str::uuid()]);
    }

    private function purchase(Request $request, array $key, object $row, int $actor): void
    {
        $decimal = ['required', 'string', 'regex:/^\d{1,14}(\.\d{1,4})?$/D'];
        $data = $request->validate(['purchased_on' => 'required|date_format:Y-m-d', 'supplier' => 'required|string|max:160',
            'quantity' => $decimal, 'unit_price' => $decimal, 'currency' => ['required', 'regex:/^[A-Z]{3}$/D'],
            'invoice' => 'nullable|string|max:100', 'url' => 'nullable|url:http,https|max:1024',
            'warranty_until' => 'nullable|date_format:Y-m-d|after_or_equal:purchased_on']);
        InventoryTree::ensure(bccomp($data['quantity'], '0', 4) > 0, 'Miktar sıfırdan büyük olmalıdır.');
        InventoryTree::ensure($row->tracking === 'measure' || bccomp($data['quantity'], bcadd($data['quantity'], '0', 0), 4) === 0, 'Adet miktarı tam sayı olmalıdır.');
        $data['total'] = bcmul($data['quantity'], $data['unit_price'], 8);
        DB::table('purchases')->insert($key + $data + ['created_by' => $actor]);
    }
}
