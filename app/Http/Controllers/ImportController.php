<?php

namespace App\Http\Controllers;

use App\Models\ExchangePackage;
use App\Models\UploadScan;
use App\Models\InventoryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ImportController
{
    public function handle(Request $request, int $workspace, int $inventory)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $actor = InventoryAccess::memberships($request)->where($scope)->firstOrFail();
        if ($request->isMethodSafe() && $request->has('export')) {
            abort_unless(InventoryAccess::permits($actor, 'export'), 403);
            [$products] = ProductController::visible($scope, $actor);
            $p = $products->where('id', $request->integer('export'))->firstOrFail();
            $data = ['name' => $p->name, 'brand' => $p->brand, 'model' => $p->model, 'mpn' => $p->mpn, 'barcode' => $p->barcode, 'attributes' => []];
            $fields = [];
            foreach (json_decode($p->attributes, true) as $a) {
                if ($a['type'] === 'file') {
                    continue;
                }
                $fields[] = $a;
                $data['attributes'][] = ['name' => $a['key'], 'unit' => $a['unit'] ?? null, 'value' => $a['value'], 'verification' => 'unknown', 'source_ids' => []];
            }

            $sources = [];
            if ($request->boolean('sources')) {
                abort_unless(InventoryAccess::permits($actor, 'ai') && InventoryAccess::permits($actor, 'product.create'), 403);
                $review = DB::table('import_reviews')->where($scope)->where(['created_by' => $actor->user_id, 'product_id' => $p->id, 'state' => 'approved'])->firstOrFail();
                $payload = json_decode($review->payload, true, flags: JSON_THROW_ON_ERROR);
                $accepted = json_decode($review->accepted, true, flags: JSON_THROW_ON_ERROR);
                $ids = [];
                foreach ($data['attributes'] as $i => $field) {
                    $matches = [];
                    foreach ($accepted as $index) {
                        $original = $payload['product']['attributes'][$index] ?? null;
                        $match = ($fields[$i]['custom'] ?? false)
                            ? rtrim($field['name'], '_') === 'import_'.$index && $fields[$i]['label'] === ($original['name'] ?? null)
                            : $field['name'] === ($original['name'] ?? null);
                        if ($original && $match && $field['value'] === $original['value'] && $field['unit'] === ($original['unit'] ?? null)) {
                            $matches[] = $original;
                        }
                    }
                    if (count($matches) === 1) {
                        $data['attributes'][$i] = $matches[0];
                        $ids = array_merge($ids, $matches[0]['source_ids'] ?? []);
                    }
                }
                $sources = array_values(array_filter($payload['sources'], fn ($source) => in_array($source['id'], $ids, true)));
            }
            $attachments = [];
            if ($request->has('media')) {
                abort_unless($actor->role === 'admin', 403);
                $media = $request->validate(['media' => 'required|uuid'])['media'];
                $item = DB::table('media_files')->where($scope)->where(['subject' => 'product', 'subject_id' => $p->id, 'id' => $media])
                    ->whereNull('purchase_id')->whereIn('kind', ['ai', 'photo', 'manufacturer', 'datasheet', 'manual', 'drawing', 'diagram'])->firstOrFail();
                $pdf = $item->mime === 'application/pdf';
                $file = "media/$workspace/$inventory/product/{$p->id}/{$item->id}/".($pdf ? 'original' : '1024');
                $disk = Storage::disk('local');
                abort_unless($disk->exists($file) && $disk->size($file) <= 2097152, 422);
                $bytes = $disk->get($file);
                abort_unless(is_string($bytes) && (! $pdf || hash_equals($item->sha256, hash('sha256', $bytes))), 409);
                $attachments[$pdf ? "documents/{$item->kind}.pdf" : "images/{$item->kind}.webp"] = $bytes;
            }

            return response(ExchangePackage::make($data, $sources, $attachments), 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="product-'.$p->number.'.bkstok"']);
        }
        abort_unless(InventoryAccess::permits($actor, 'ai') && InventoryAccess::permits($actor, 'product.create'), 403);
        $key = $scope + ['created_by' => $actor->user_id];
        $query = DB::table('import_reviews')->where($key);
        if ($request->isMethodSafe()) {
            [$products] = ProductController::visible($scope, $actor);
            $rows = $query->where(fn ($q) => $q->whereNull('product_id')->orWhereIn('product_id', $products->select('id')))->orderByDesc('updated_at')->get();
            foreach ($rows as $r) {
                $r->payload = json_decode($r->payload, true);
                $r->attachment_kinds = array_map([ExchangePackage::class, 'attachmentKind'], $r->payload['attachments'] ?? []);
                $r->accepted = json_decode($r->accepted ?? '[]', true);
            }

            if ($actor->role === 'admin') {
                $pending = [];
                foreach ($rows as $row) {
                    if ($row->state !== 'pending') {
                        continue;
                    }
                    $row->image_matches = [];
                    foreach ($row->payload['attachments'] ?? [] as $name) {
                        if (str_starts_with($name, 'images/') && isset($row->payload['hashes'][$name])) {
                            $pending[$row->payload['hashes'][$name]][$row->id] = $row;
                        }
                    }
                }
                foreach (array_chunk(array_keys($pending), 500) as $hashes) {
                    $images = DB::table('media_files')->where($scope)->where('subject', 'product')->whereIn('kind', ['photo', 'manufacturer', 'ai'])
                        ->whereIn('subject_id', (clone $products)->select('id'))->whereIn('sha256', $hashes)->distinct()->get(['subject_id', 'sha256']);
                    foreach ($images as $image) {
                        foreach ($pending[$image->sha256] as $row) {
                            if (! in_array($image->subject_id, $row->image_matches, true)) {
                                $row->image_matches[] = $image->subject_id;
                            }
                        }
                    }
                }
            }

            return response()->json($rows);
        }
        if ($request->has('cancel')) {
            $id = $request->validate(['cancel' => 'required|uuid'])['cancel'];
            abort_unless($query->where('id', $id)->where('state', 'pending')->update(['state' => 'cancelled', 'updated_at' => now()]), 409);

            return response()->noContent();
        }
        $f = $request->validate(['package' => 'required|file|max:10240'])['package'];
        abort_unless(strtolower($f->getClientOriginalExtension()) === 'bkstok', 422);
        UploadScan::check($f->get());
        $payload = ExchangePackage::read($f->getRealPath());
        $digest = hash('sha256', json_encode($payload['hashes']));

        return DB::transaction(function () use ($workspace, $inventory, $key, $digest, $payload, $query) {
            DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
            $existing = $query->where('digest', $digest)->first();
            if ($existing) {
                if ($existing->state === 'cancelled') {
                    $query->update(['state' => 'pending', 'updated_at' => now()]);
                }

                return response()->json(['id' => $existing->id, 'repeat' => true]);
            }
            $id = (string) Str::uuid();
            DB::table('import_reviews')->insert($key + ['id' => $id, 'digest' => $digest, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);

            return response()->json(['id' => $id, 'repeat' => false], 201);
        });
    }
}
