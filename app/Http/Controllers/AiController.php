<?php

namespace App\Http\Controllers;

use App\Models\ExchangePackage;
use App\Models\InventoryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

final class AiController
{
    public function handle(Request $request, int $workspace, int $inventory)
    {
        $actor = InventoryAccess::memberships($request)
            ->where(['workspace_id' => $workspace, 'inventory_id' => $inventory])->firstOrFail();
        abort_unless(InventoryAccess::permits($actor, 'ai') && InventoryAccess::permits($actor, 'product.create'), 403);
        if ($request->isMethodSafe()) {
            return response()->json(['mode' => 'free-only'])->header('Cache-Control', 'no-store');
        }
        abort_unless($request->expectsJson(), 403);
        $data = $request->validate(['action' => 'required|in:lookup,package', 'consent' => 'accepted', 'provider' => 'prohibited']);
        if ($data['action'] === 'lookup') {
            $isbn = $request->validate(['isbn' => ['required','string','regex:/^(?:97[89]\d{10}|\d{9}[\dX])$/D']])['isbn'];
            return $this->lookup($isbn);
        }
        $fields = ['author','publisher','isbn','publication_year','edition','page_count','language','series','description','tags'];
        $rules = ['name'=>'required|string|max:180', 'category'=>'nullable|string|max:180','brand'=>'nullable|string|max:180',
            'model'=>'nullable|string|max:180','barcode'=>'nullable|string|max:180'];
        foreach ($fields as $key) {
            $rules[$key] = in_array($key, ['publication_year','page_count'], true)
                ? 'nullable|integer|min:1|max:999999' : 'nullable|string|max:450';
        }
        $product = $request->validate($rules);
        $product['attributes'] = [];
        foreach ($fields as $key) {
            if (filled($product[$key] ?? null)) {
                $product['attributes'][] = ['name'=>$key, 'value'=>$product[$key], 'verification'=>'user','source_ids'=>['u']];
            }
            unset($product[$key]);
        }
        $bytes = ExchangePackage::make($product, [['id'=>'u','type'=>'user','description'=>'User-reviewed input']]);
        return response($bytes, 200, ['Content-Type'=>'application/zip','Content-Disposition'=>'attachment; filename="product.bkstok"', 'Cache-Control'=>'private, no-store']);
    }

    private function lookup(string $isbn)
    {
        $short = strlen($isbn) === 10;
        $sum = 0;
        foreach (str_split($isbn) as $i=>$digit) {
            $sum += ($digit === 'X' ? 10 : (int) $digit) * ($short ? 10-$i : ($i%2 ? 3 : 1));
        }
        abort_unless($sum % ($short ? 11 : 10) === 0 && $sum > 0, 422);
        // Global outbound service throttle contains no inventory or lookup data.
        abort_unless(RateLimiter::attempt('openlibrary-outbound', 1, fn () => true, 1), 429);
        $key = 'ISBN:'.$isbn;
        try {
            $res = Http::acceptJson()->withUserAgent('BKstok (https://github.com/BKroboTech/BKstok)')
                ->withoutRedirecting()->connectTimeout(4)->timeout(12)
                ->get('https://openlibrary.org/api/books', ['bibkeys'=>$key,'format'=>'json','jscmd'=>'data']);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            abort(503);
        }
        abort_if($res->status() === 429, 429);
        abort_unless($res->ok(), 503);
        $book = $res->json()[$key] ?? null;
        abort_unless(is_string($book['title'] ?? null), 404);
        $names = fn ($rows) => collect($rows)->pluck('name')->filter(fn ($name) => is_string($name))->implode(', ');
        preg_match('/\b\d{4}\b/', (string) ($book['publish_date'] ?? ''), $year);
        return response()->json(['name'=>$book['title'], 'author'=>$names($book['authors'] ?? []),
            'publisher'=>$names($book['publishers'] ?? []), 'publication_year'=>$year[0] ?? '',
            'page_count'=>$book['number_of_pages'] ?? '', 'barcode'=>$isbn,'isbn'=>$isbn,'category'=>'Kitaplar'])
            ->header('Cache-Control', 'private, no-store');
    }
}
