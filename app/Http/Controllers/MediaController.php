<?php

namespace App\Http\Controllers;

use App\Models\ExchangePackage;
use App\Models\InventoryAccess;
use App\Models\MediaImage;
use App\Models\UploadScan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MediaController
{
    public static function attachCovers(array $scope, Collection $products): void
    {
        $ids = $products->pluck('id');
        $covers = DB::table('media_files')->where($scope)->where('subject', 'product')
            ->whereIn('subject_id', $ids)->where('featured', true)->where('mime', 'like', 'image/%')
            ->whereNotIn('kind', ['invoice', 'warranty'])->get(['subject_id', 'id', 'kind'])->keyBy('subject_id');
        foreach ($products as $p) {
            $cover = $covers->get($p->id);
            $p->cover = $cover ? ['id' => $cover->id, 'ai' => $cover->kind === 'ai'] : null;
        }
    }

    public function handle(Request $request, int $workspace, int $inventory, string $subject, int $record, ?string $file = null, ?string $variant = null)
    {
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $disk = Storage::disk('local');
        $created = null;
        try {
            return DB::transaction(function () use ($request, $scope, $workspace, $inventory, $subject, $record, $file, $variant, $disk, &$created) {
                $write = $request->isMethod('post');
                $actor = InventoryAccess::memberships($request)->where($scope)->firstOrFail();
                $admin = $actor->role === 'admin';
                $edit = $admin || ($subject !== 'location' && InventoryAccess::permits($actor, 'product.edit'));
                if ($write) {
                    abort_unless($edit && ! $file, 403);
                    DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->lockForUpdate()->firstOrFail();
                }
                [$products,,$places] = ProductController::visible($scope, $actor);
                if ($subject === 'location') {
                    abort_unless($places->has($record), 404);
                } else {
                    $id = $subject === 'device' ? DB::table('product_instances')->where($scope)->where('id', $record)->firstOrFail()->product_id : $record;
                    $product = $products->where('id', $id)->firstOrFail();
                    if ($product->status === 'archived') {
                        $edit = false;
                    }
                }
                $key = $scope + ['subject' => $subject, 'subject_id' => $record];
                $query = DB::table('media_files')->where($key);
                if (! $admin) {
                    $query->whereNotIn('kind', ['invoice', 'warranty', 'text', 'cad']);
                }
                $root = "media/$workspace/$inventory/$subject/$record/";
                if (! $write) {
                    if (! $file) {
                        $fields = ['id', 'series', 'revision', 'featured', 'mime', 'kind', 'created_at'];
                        if ($admin) {
                            $fields = [...$fields, 'name', 'bytes', 'source', 'description', 'sha256', 'created_by', 'purchase_id'];
                        }

                        $files = $query->orderByDesc('created_at')->orderByDesc('revision')->get($fields);
                        if ($admin && $files->isNotEmpty()) {
                            $copies = DB::table('media_files')->where($scope)->whereIn('sha256', $files->pluck('sha256')->unique())
                                ->groupBy('sha256')->selectRaw('sha256, COUNT(DISTINCT series) AS copies')->pluck('copies', 'sha256');
                            foreach ($files as $entry) {
                                $entry->copies = (int) $copies[$entry->sha256];
                            }
                        }

                        return response()->json(['files' => $files, 'admin' => $admin, 'edit' => $edit, 'heic' => MediaImage::heic(), 'gd' => function_exists('imagewebp')]);
                    }
                    $row = $query->where('id', $file)->firstOrFail();
                    $pdf = $row->mime === 'application/pdf';
                    $original = $variant === 'original';
                    abort_unless($original || $pdf || str_starts_with($row->mime, 'image/'), 403);
                    abort_unless($original ? $admin : ($pdf ? $variant === 'pdf' : in_array($variant, ['256', '512', '1024'], true)), 403);
                    $path = $root.$file.'/'.($pdf || $original ? 'original' : $variant);
                    $bytes = $disk->get($path);
                    abort_if($bytes === null, 404);
                    if ($pdf || $original) {
                        abort_unless(hash_equals($row->sha256, hash('sha256', $bytes)), 409, 'Bütünlük hatası.');
                    }

                    return response($bytes, 200, ['Content-Type' => $original ? 'application/octet-stream' : ($pdf ? 'application/pdf' : 'image/webp'), 'Content-Disposition' => $original ? 'attachment; filename="'.$file.'.'.pathinfo($row->name, PATHINFO_EXTENSION).'"' : 'inline', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'"]);
                }
                abort_unless($edit, 403);
                if ($request->has('featured')) {
                    $row = (clone $query)->where('id', $request->validate(['featured' => 'required|uuid'])['featured'])->where('mime', 'like', 'image/%')->firstOrFail();
                    (clone $query)->where('featured', true)->update(['featured' => false]);
                    $query->where('id', $row->id)->update(['featured' => true]);

                    return response()->noContent();
                }
                $data = $request->validate(['file' => 'required|file|max:12288', 'kind' => 'required|in:photo,manufacturer,label,serial,port,damage,package,ai,datasheet,manual,drawing,diagram,invoice,warranty,calibration,test,service,compliance,other,text,cad', 'source' => 'nullable|url:http,https|max:1000', 'description' => 'nullable|string|max:500', 'purchase_id' => 'nullable|integer|min:1', 'previous' => 'nullable|uuid', 'rotation' => 'in:0,90,180,270', 'brightness' => 'integer|between:-80,80', 'contrast' => 'integer|between:-60,60', 'crop' => 'boolean']);
                abort_if(! $admin && in_array($data['kind'], ['invoice', 'warranty']), 403);
                $technical = in_array($data['kind'], ['text', 'cad'], true);
                abort_if($technical && ! $admin, 403);
                $purchaseId = isset($data['purchase_id']) ? (int) $data['purchase_id'] : null;
                if ($purchaseId !== null) {
                    abort_unless($admin, 403);
                    abort_unless($subject === 'product' && in_array($data['kind'], ['invoice', 'warranty'], true), 422);
                    DB::table('purchases')->where($scope)->where('product_id', $record)->where('id', $purchaseId)->firstOrFail();
                }
                $f = $data['file'];
                $filename = $f->getClientOriginalName();
                $imagePath = $f->getRealPath();
                if ($request->has('attachment')) {
                    abort_unless($admin && $subject === 'product' && isset($product) && $product->status === 'draft', 403);
                    $input = $request->validate(['review' => 'required|uuid', 'attachment' => 'required|string|max:130', 'confirmed' => 'required|accepted', 'previous' => 'prohibited', 'purchase_id' => 'prohibited']);
                    abort_unless(strtolower($f->getClientOriginalExtension()) === 'bkstok', 422);
                    $review = DB::table('import_reviews')->where($scope)->where(['id' => $input['review'], 'created_by' => $actor->user_id, 'product_id' => $record, 'state' => 'approved'])->lockForUpdate()->firstOrFail();
                    $attachment = $input['attachment'];
                    UploadScan::check($f->get());
                    $package = ExchangePackage::read($imagePath, $attachment);
                    abort_unless(hash_equals($review->digest, hash('sha256', json_encode($package['hashes']))), 409);
                    $payload = json_decode($review->payload, true, flags: JSON_THROW_ON_ERROR);
                    abort_if(isset($payload['transferred'][$attachment]), 409);
                    $filename = basename($attachment);
                    $raw = $package['content'];
                    UploadScan::check($raw);
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw);
                    $expected = ExchangePackage::attachmentKind($attachment);
                    abort_unless($data['kind'] === $expected, 422);
                    if ($mime === 'image/jpeg') {
                        $temp = tmpfile();
                        abort_unless($temp && fwrite($temp, $raw) === strlen($raw) && fflush($temp), 500);
                        $imagePath = stream_get_meta_data($temp)['uri'];
                    }
                } else {
                    $raw = $f->get();
                    UploadScan::check($raw);
                    $mime = $f->getMimeType();
                }
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if ($mime === 'image/heif') {
                    $mime = 'image/heic';
                }
                if ($technical) {
                    abort_unless(in_array($mime, ['text/plain', 'model/step', 'application/step'], true)
                        && mb_check_encoding($raw, 'UTF-8') && trim($raw) !== '' && ! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $raw), 422);
                    if ($data['kind'] === 'cad') {
                        abort_unless(in_array($ext, ['step', 'stp'], true) && str_starts_with(trim($raw), 'ISO-10303-21;')
                            && str_ends_with(trim($raw), 'END-ISO-10303-21;') && str_contains($raw, 'HEADER;') && str_contains($raw, 'DATA;'), 422);
                        $mime = 'model/step';
                    } else {
                        abort_unless($ext === 'txt' && $mime === 'text/plain', 422);
                    }
                }
                $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic', 'heif' => 'image/heic', 'pdf' => 'application/pdf'];
                abort_unless(($technical || (isset($types[$ext]) && $types[$ext] === $mime)) && strlen($filename) <= 255, 422, 'Dosya uzantısı veya içeriği geçersiz.');
                $pdf = $mime === 'application/pdf';
                abort_unless($pdf === in_array($data['kind'], ['datasheet', 'manual', 'drawing', 'diagram', 'invoice', 'warranty', 'calibration', 'test', 'service', 'compliance', 'other']), 422, 'Belge için PDF, fotoğraf için görsel seçin.');
                if ($pdf) {
                    abort_unless(str_starts_with($raw, '%PDF-') && str_ends_with(rtrim($raw), '%%EOF') && ! preg_match('~/((JavaScript|JS|Launch|EmbeddedFile|OpenAction|RichMedia)\b)~i', $raw), 422, 'PDF doğrulanamadı.');
                }
                $settings = ($pdf || $technical) ? [] : $request->only(['rotation', 'brightness', 'contrast', 'crop']);
                ksort($settings);
                $hash = hash('sha256', $raw);
                $id = (string) Str::uuid();
                $series = $id;
                $revision = 1;
                if (! empty($data['previous'])) {
                    $old = (clone $query)->where('id', $data['previous'])->firstOrFail();
                    abort_if($purchaseId !== null && $purchaseId !== $old->purchase_id, 409);
                    $purchaseId = $old->purchase_id;
                    $series = $old->series;
                    $revision = $old->revision + 1;
                    abort_if($old->kind !== $data['kind'] || (clone $query)->where('series', $series)->where('revision', '>=', $revision)->exists(), 409, 'Son sürümü ve aynı türü seçin.');
                }
                foreach ((clone $query)->where('sha256', $hash)->get() as $dup) {
                    abort_if($dup->series !== $series || json_decode($dup->settings, true) == $settings, 409, 'Bu dosya zaten kayıtlı.');
                }
                $parts = ['original' => $raw] + ($pdf || $technical ? [] : MediaImage::render($raw, $mime, $settings, $imagePath));
                $created = $root.$id;
                foreach ($parts as $suffix => $content) {
                    abort_unless($disk->put($created.'/'.$suffix, $content, 'private'), 500);
                }
                DB::table('media_files')->insert($key + ['id' => $id, 'purchase_id' => $purchaseId, 'series' => $series, 'revision' => $revision, 'created_by' => $actor->user_id, 'kind' => $data['kind'], 'source' => $data['source'] ?? null, 'description' => $data['description'] ?? null, 'name' => $filename, 'bytes' => strlen($raw), 'mime' => $mime, 'sha256' => $hash, 'settings' => json_encode($settings), 'created_at' => now()]);

                if (isset($review)) {
                    if (! isset($attachment)) {
                        abort(422);
                    }
                    $payload['transferred'][$attachment] = $id;
                    DB::table('import_reviews')->where($scope)->where('created_by', $actor->user_id)->where('id', $review->id)->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
                }

                return response()->json(['id' => $id], 201);
            });
        } catch (\Throwable $e) {
            if ($created) {
                $disk->deleteDirectory($created);
            }throw $e;
        }
    }
}
