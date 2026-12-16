<?php

namespace App\Http\Controllers;

use App\Models\InventoryTree;
use App\Models\ProductTable;
use App\Models\ReportFile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait StructureExchange
{
    private function snapshot(InventoryTree $tree, object $actor): array
    {
        $nodes = $tree->listing($actor);
        $rev = hash_hmac('sha256', json_encode([$tree->scope, $tree->table, $nodes], JSON_THROW_ON_ERROR), config('app.key'));
        $rows = [];
        foreach ($nodes as $n) {
            if ($n['archived']) {
                continue;
            }
            $base = ['Ref' => 'ID'.$n['id'], 'Parent' => $n['parent_id'] ? 'ID'.$n['parent_id'] : '',
                'Name' => $n['name'], 'Position' => (string) $n['position']];
            $rows[] = $base + ($tree->table === 'locations'
                ? ['Kind' => $n['box_number'] ? 'Kutu' : $n['kind'], 'Code' => $n['physical_code'] ?? '', 'Box' => $n['code'] ?? '']
                : ['Color' => $n['color'], 'Icon' => $n['icon'], 'Tags' => json_encode($n['tags'], JSON_UNESCAPED_UNICODE),
                    'Fields' => json_encode($n['fields'], JSON_UNESCAPED_UNICODE)]) + ['Revision' => $rev];
        }

        return [$rev, $rows];
    }

    private function sheet(InventoryTree $tree, object $actor, Request $request)
    {
        [$rev, $rows] = $this->snapshot($tree, $actor);
        $sample = ['Ref' => 'A', 'Parent' => '', 'Name' => $tree->table === 'locations' ? 'Dolap 1' : 'Kitaplar', 'Position' => '1']
            + ($tree->table === 'locations' ? ['Kind' => 'Dolap', 'Code' => 'D1', 'Box' => '']
                : ['Color' => '#0D70B0', 'Icon' => 'Folder', 'Tags' => '[]', 'Fields' => '[]']) + ['Revision' => ''];
        $child = array_replace($sample, ['Ref' => 'B', 'Parent' => 'A'] + ($tree->table === 'locations'
            ? ['Name' => 'Raf 1', 'Kind' => 'Raf', 'Code' => 'D1-R1'] : ['Name' => 'Bilim']));
        if ($request->input('action') === 'parse') {
            $file = $request->validate(['file' => 'required|file|max:1536|extensions:xlsx'])['file'];
            $table = ProductTable::excel($file->getRealPath(), 1000);
            $headers = array_shift($table);
            InventoryTree::ensure($headers === array_keys($sample) && count($table) > 0, 'Şablon başlıklarını ve satırları kontrol edin.');
            $result = [];
            foreach ($table as $line) {
                InventoryTree::ensure(count($line) === count($headers), 'Sütun sayısı hatalı.');
                $result[] = array_combine($headers, $line);
            }

            return response()->json($result);
        }
        if ($request->input('format') === 'xlsx') {
            $out = $request->boolean('template') ? [$sample, $child] : $rows;
            InventoryTree::ensure(count($out) > 0 && count($out) <= 1000, 'Excel için 1–1000 satır gerekir.');
            foreach ($out as $line) {
                InventoryTree::ensure(mb_strlen($line['Fields'] ?? '') <= 32000, 'Uzun alanlar için JSON kullanın.');
            }

            return ReportFile::download('xlsx', $out);
        }

        return response()->json(['revision' => $rev, 'rows' => $rows, 'headers' => array_keys($sample)]);
    }

    // Called after admin authorization, inventory lock and request replay checks.
    private function syncTree(InventoryTree $tree, object $actor, Request $request, string $id, string $hash)
    {
        [$rev, $rows] = $this->snapshot($tree, $actor);
        $data = $request->validate(['revision' => 'required|string', 'mirror' => 'required|boolean',
            'items' => 'required|array|list|min:1|max:1000']);
        InventoryTree::ensure(hash_equals($rev, $data['revision']), 'Liste değişti. Yeniden dışa aktarın.');
        $existing = array_column($rows, null, 'Ref');
        $refs = [];
        $pending = [];
        $signed = false;
        foreach ($data['items'] as $i => $line) {
            InventoryTree::ensure(is_array($line), 'Geçersiz satır.');
            $ref = $line['Ref'] ?? null;
            InventoryTree::ensure(is_string($ref) && preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,63}$/D', $ref)
                && ! isset($pending[$ref]), 'Ref · '.($i + 2));
            if (isset($existing[$ref])) {
                InventoryTree::ensure(($line['Revision'] ?? '') === $rev, 'Liste değişti. Yeniden dışa aktarın.');
                $signed = true;
            } else {
                InventoryTree::ensure(empty($line['Revision']) && ! preg_match('/^ID[0-9]+$/i', $ref), 'Ref · '.$ref);
            }
            $pending[$ref] = $line;
        }
        $missing = $data['mirror'] ? array_diff_key($existing, $pending) : [];
        InventoryTree::ensure(! $missing || $signed, 'Eşitleme için güncel dışa aktarımı kullanın.');
        $records = $tree->query()->where('archived', false)->get()->keyBy('id');
        foreach ($records as $row) {
            $refs['ID'.$row->id] = $row->id;
        }
        $events = [];
        $locations = $tree->table === 'locations';
        foreach ($pending as $ref => $line) {
            $parent = $line['Parent'] ?? '';
            InventoryTree::ensure(is_string($parent) && ($parent === '' || isset($pending[$parent]) || isset($refs[$parent]))
                && ! isset($missing[$parent]), 'Parent · '.$ref);
        }
        while ($pending) {
            $before = count($pending);
            foreach ($pending as $ref => $line) {
                $parent = $line['Parent'] ?? '';
                if ($parent !== '' && ! isset($refs[$parent])) {
                    continue;
                }
                unset($pending[$ref]);
                if (isset($existing[$ref]) && collect($existing[$ref])->every(fn ($v, $k) => (string) ($line[$k] ?? '') === (string) $v)) {
                    continue;
                }
                $old = isset($refs[$ref]) ? $records[$refs[$ref]] : null;
                $values = ['name' => $line['Name'] ?? null, 'position' => $line['Position'] ?? 0,
                    'parent_id' => $refs[$parent] ?? null];
                try {
                    if ($locations) {
                        InventoryTree::ensure(($line['Box'] ?? '') === ($existing[$ref]['Box'] ?? ''), 'Box');
                        $values += ['kind' => $line['Kind'] ?? null, 'physical_code' => $line['Code'] ?? null];
                    } else {
                        $values += ['color' => $line['Color'] ?? '#0D70B0', 'icon' => $line['Icon'] ?? 'Folder'];
                        foreach (['Fields', 'Tags'] as $key) {
                            $raw = $line[$key] ?? '[]';
                            InventoryTree::ensure(is_string($raw) && str_starts_with(ltrim($raw), '['), $key);
                            $values[strtolower($key)] = json_decode($raw, true, 12);
                        }
                    }
                    $valid = $this->validateNode(Request::create('/', 'POST', $values), $tree, $old);
                    if ($old) {
                        if (collect($valid)->every(fn ($v, $k) => $v === $old->$k || ($k === 'position' && (int) $v === (int) $old->$k))) {
                            continue;
                        }
                        $tree->query()->where('id', $old->id)->update($valid);
                    } else {
                        $refs[$ref] = $tree->query()->insertGetId($tree->scope + $valid);
                    }
                    $events[] = [$refs[$ref], $old ? 'save' : 'create', $old?->parent_id, $valid['parent_id']];
                } catch (UniqueConstraintViolationException) {
                    InventoryTree::ensure(false, $ref.' · Code');
                } catch (ValidationException $e) {
                    InventoryTree::ensure(false, $ref.' · '.$e->getMessage());
                }
            }
            InventoryTree::ensure(count($pending) < $before, 'Döngü veya geçersiz üst kayıt.');
        }
        foreach (array_reverse($missing, true) as $ref => $line) {
            $node = $refs[$ref];
            $occupied = $locations
                ? DB::table('product_locations')->where($tree->scope)->where('location_id', $node)->exists()
                    || DB::table('product_instances')->where($tree->scope)->where('location_id', $node)->exists()
                    || DB::table('stock_balances')->where($tree->scope)->where('location_id', $node)->exists()
                : DB::table('products')->where($tree->scope)->where('category_id', $node)->exists();
            InventoryTree::ensure(! $occupied && ! $tree->query()->where('parent_id', $node)->where('archived', false)->exists(),
                $ref.' · Önce bağlı kayıtları taşıyın.');
            $tree->query()->where('id', $node)->update(['archived' => true]);
            $events[] = [$node, 'archive', $records[$node]->parent_id, $records[$node]->parent_id];
        }
        $tree->listing($actor);
        foreach ($events as $i => [$node, $action, $old, $new]) {
            DB::table('structure_events')->insert($tree->scope + ['actor_id' => $actor->user_id, 'resource' => $tree->table,
                'action' => $action, 'node_id' => $node, 'old_parent' => $old, 'new_parent' => $new,
                'request_id' => $i ? (string) Str::uuid() : $id, 'fingerprint' => $hash]);
        }

        return response()->json(['id' => $events[0][0] ?? null, 'changed' => count($events)]);
    }
}
