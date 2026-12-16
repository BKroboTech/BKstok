<?php

namespace App\Http\Controllers;

use App\Models\InventoryAccess;
use App\Models\InventoryTree;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StructureController
{
    use StructureExchange;

    public function handle(Request $request, int $workspace, int $inventory, string $resource, ?int $node = null)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $tree = new InventoryTree($scope, $resource);

        return DB::transaction(function () use ($request, $scope, $tree, $node, $resource, $workspace, $inventory) {
            $write = ! $request->isMethodSafe();
            $membership = InventoryAccess::memberships($request)->where($scope);
            $actor = ($write ? $membership->lockForUpdate() : $membership)->firstOrFail();
            if (! $write && ! $node) {
                return response()->json(['nodes' => $tree->listing($actor), 'types' => InventoryTree::TYPES, 'icons' => InventoryTree::ICONS]);
            }
            abort_unless($actor->role === 'admin', 403);
            if (! $write) {
                $tree->query()->where('id', $node)->firstOrFail();

                return response()->json($tree->permissions($node));
            }
            DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
            if (! $node && in_array($request->input('action'), ['sheet', 'parse'], true)) {
                return $this->sheet($tree, $actor, $request);
            }
            $id = $request->validate(['request_id' => 'required|uuid'])['request_id'];
            $hash = hash('sha256', json_encode([$actor->user_id, $resource, $node, $request->method(), $request->except('_token')]));
            $previous = DB::table('structure_events')->where($scope)->where('request_id', $id)->first();
            if ($previous) {
                abort_unless(hash_equals($previous->fingerprint, $hash), 409);

                return response()->json(['id' => $previous->node_id]);
            }

            if (! $node && $request->input('action') === 'sync') {
                return $this->syncTree($tree, $actor, $request, $id, $hash);
            }
            if (! $node && $resource === 'locations' && $request->input('action') === 'bulk') {
                return $this->bulk($request, $tree, $actor, $id, $hash);
            }

            $row = $node ? $tree->query()->where('id', $node)->firstOrFail() : null;
            $action = $node ? $request->validate(['action' => 'required|in:save,archive,restore,remove,merge,access'])['action'] : 'create';
            $parent = $row?->parent_id;
            if ($row && ! empty($row->merged_into)) {
                abort(409);
            }
            if ($row?->archived && ! in_array($action, ['restore', 'remove'])) {
                abort(409);
            }
            if (in_array($action, ['merge', 'remove', 'archive'], true)) {
                $occupied = $resource === 'categories'
                  ? DB::table('products')->where($scope)->where('category_id', $node)->exists()
                  : DB::table('product_locations')->where($scope)->where('location_id', $node)->exists()
                     || DB::table('product_instances')->where($scope)->where('location_id', $node)->exists();
                InventoryTree::ensure(! $occupied, 'Önce bağlı ürünleri veya cihazları taşıyın.');
            }
            if ($action === 'access') {
                $this->grant($request, $tree, $node);
            } elseif ($action === 'merge') {
                abort_unless($resource === 'categories', 404);
                $target = $request->validate(['target' => 'required|integer|min:1'])['target'];
                $this->merge($tree, $row, (int) $target);
                $parent = $target;
            } elseif (in_array($action, ['remove', 'archive', 'restore'])) {
                if ($action !== 'restore') {
                    InventoryTree::ensure(! $tree->query()->where('parent_id', $node)->exists(), 'Önce alt kayıtları taşıyın.');
                } elseif ($parent) {
                    $tree->query()->where('id', $parent)->where('archived', false)->firstOrFail();
                }
                if ($action === 'remove' && $resource === 'categories') {
                    InventoryTree::ensure(! $tree->query()->where('merged_into', $node)->exists(), 'Birleştirme hedefi silinemez.');
                }
                $tree->query()->where('id', $node)->update($action === 'remove' ? ['deleted_at' => now()] : ['archived' => $action === 'archive']);
            } else {
                $data = $this->validateNode($request, $tree, $row);
                $parent = $data['parent_id'];
                if ($parent !== null) {
                    $tree->query()->where('id', $parent)->where('archived', false)->firstOrFail();
                }
                try {
                    if ($node) {
                        $tree->query()->where('id', $node)->update($data);
                    } else {
                        $node = $tree->query()->insertGetId($scope + $data);
                    }
                } catch (UniqueConstraintViolationException) {
                    InventoryTree::ensure(false, 'Fiziksel kod daha önce kullanılmış.');
                }
            }
            // Re-evaluate descendants before committing a move or schema change.
            $tree->listing($actor);
            DB::table('structure_events')->insert($scope + ['actor_id' => $actor->user_id, 'resource' => $resource,
                'action' => $action, 'node_id' => $node, 'old_parent' => $row?->parent_id, 'new_parent' => $parent, 'request_id' => $id, 'fingerprint' => $hash]);

            return response()->json(['id' => $node]);
        }, 3);
    }

    // In the same locked transaction as single creates. Parent indices only point backwards.
    private function bulk(Request $request, InventoryTree $tree, object $actor, string $id, string $hash)
    {
        $data = $request->validate([
            'parent_id' => 'present|nullable|integer|min:1',
            'items' => 'required|array|list|min:1|max:500',
        ]);
        $root = $data['parent_id'];
        if ($root !== null) {
            $tree->query()->where('id', $root)->where('archived', false)->firstOrFail();
        }
        $ids = [];
        foreach ($data['items'] as $i => $item) {
            InventoryTree::ensure(is_array($item), 'Geçersiz konum.');
            $entry = validator($item, [
                'parent' => 'present|nullable|integer|min:0|lt:'.$i,
                'name' => 'required|string|max:120',
                'kind' => 'required|string|max:40',
                'physical_code' => ['required', 'string', 'max:64', 'regex:/^[A-Z][A-Z0-9-]*$/D', 'not_regex:/^K[0-9]+$/D'],
                'position' => 'required|integer|min:0|max:999999',
            ])->validate();
            InventoryTree::ensure(mb_strtolower($entry['kind']) !== 'kutu', 'Kutuları tek tek ekleyin.');
            $parent = $entry['parent'] === null ? $root : $ids[(int) $entry['parent']];
            unset($entry['parent']);
            try {
                $ids[$i] = $tree->query()->insertGetId($tree->scope + $entry + ['parent_id' => $parent]);
            } catch (UniqueConstraintViolationException) {
                InventoryTree::ensure(false, 'Fiziksel kod daha önce kullanılmış.');
            }
            DB::table('structure_events')->insert($tree->scope + [
                'actor_id' => $actor->user_id, 'resource' => 'locations', 'action' => 'create',
                'node_id' => $ids[$i], 'old_parent' => null, 'new_parent' => $parent,
                'request_id' => $i === 0 ? $id : (string) \Illuminate\Support\Str::uuid(), 'fingerprint' => $hash,
            ]);
        }
        $tree->listing($actor);

        return response()->json(['id' => $ids[0]]);
    }

    private function validateNode(Request $request, InventoryTree $tree, ?object $row): array
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'parent_id' => 'present|nullable|integer|min:1', 'position' => 'sometimes|integer|min:0|max:999999']);
        if ($tree->table === 'locations') {
            $data += $request->validate(['kind' => 'required|string|max:40', 'physical_code' => 'nullable|string|max:64']);
            $box = mb_strtolower($data['kind'], 'UTF-8') === 'kutu';
            if ($row) {
                InventoryTree::ensure($box === (bool) $row->box_number, 'Kutu kimliği değiştirilemez.');
            } elseif ($box) {
                $data['box_number'] = 1 + (int) DB::table('locations')->where($tree->scope)->max('box_number');
            }

            return $data;
        }
        $data += $request->validate([
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'], 'icon' => ['required', Rule::in(InventoryTree::ICONS)],
            'tags' => 'present|array|list|max:50', 'tags.*' => 'required|string|distinct:ignore_case|max:50',
            'fields' => 'present|array|list|max:100', 'fields.*' => 'array:key,label,type,unit,options',
            'fields.*.key' => ['required', 'distinct:ignore_case', 'regex:/^[a-z][a-z0-9_]{0,49}$/D'],
            'fields.*.label' => 'required|string|max:100', 'fields.*.type' => ['required', Rule::in(InventoryTree::TYPES)],
            'fields.*.unit' => 'nullable|string|max:24', 'fields.*.options' => 'sometimes|array|list|max:100',
            'fields.*.options.*' => 'required|string|max:80',
        ]);
        foreach ($data['fields'] as $field) {
            $options = $field['options'] ?? [];
            InventoryTree::ensure(($field['type'] === 'quantity') === filled($field['unit'] ?? null), 'Birim yalnızca birimli sayı için zorunludur.');
            InventoryTree::ensure(in_array($field['type'], ['select', 'multiselect']) === (count($options) > 0)
                && count(array_unique($options)) === count($options), 'Seçim alanlarına benzersiz seçenekler girin.');
        }
        $data['fields'] = $this->encodeFields($data['fields']);
        $data['tags'] = json_encode($data['tags'], JSON_THROW_ON_ERROR);

        return $data;
    }

    private function encodeFields(array $fields): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $json = json_encode($fields, $flags);
        InventoryTree::ensure(strlen($json) + strlen('{"version":1,"fields":}') <= 256000, 'Şablon 256 KB sınırını aşıyor.');

        return $json;
    }

    private function grant(Request $request, InventoryTree $tree, int $node): void
    {
        $ids = $request->validate(['users' => 'present|array|list|max:1000', 'users.*' => 'integer|min:1|distinct'])['users'];
        $members = DB::table('inventory_members')->where($tree->scope)->where('role', '!=', 'admin')->whereIn('user_id', $ids)->lockForUpdate()->get();
        InventoryTree::ensure(count($members) === count($ids), 'Yalnızca bu envanterin üyeleri seçilebilir.');
        $key = $tree->scope + ['node_id' => $node];
        $table = $tree->table.'_access';
        DB::table($table)->where($key)->delete();
        foreach ($ids as $user) {
            DB::table($table)->insert($key + ['user_id' => $user]);
        }
    }

    private function merge(InventoryTree $tree, object $source, int $target): void
    {
        $dest = $tree->query()->where('id', $target)->where('archived', false)->firstOrFail();
        for ($cursor = $dest; $cursor; $cursor = $cursor->parent_id ? $tree->query()->where('id', $cursor->parent_id)->firstOrFail() : null) {
            InventoryTree::ensure($cursor->id !== $source->id, 'Kendisiyle veya alt kategoriyle birleştirilemez.');
        }
        $fields = [];
        foreach ([...json_decode($dest->fields, true), ...json_decode($source->fields, true)] as $field) {
            $key = $field['key'];
            InventoryTree::ensure(! isset($fields[$key]) || $fields[$key] == $field, 'Şablonlar çakışıyor.');
            $fields[$key] = $field;
        }
        $tags = array_values(array_unique([...json_decode($dest->tags, true), ...json_decode($source->tags, true)]));
        InventoryTree::ensure(count($fields) <= 100 && count($tags) <= 50, 'Birleşik şablon sınırı aşıldı.');
        $tree->query()->where('id', $target)->update(['fields' => $this->encodeFields(array_values($fields)), 'tags' => json_encode($tags)]);
        $tree->query()->where('parent_id', $source->id)->update(['parent_id' => $target]);
        $tree->query()->where('id', $source->id)->update(['archived' => true, 'merged_into' => $target]);
    }
}
