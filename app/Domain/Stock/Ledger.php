<?php

namespace App\Domain\Stock;

use App\Models\InventoryTree;
use App\Models\StockMath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class Ledger
{
    use Assignments;

    private array $key;

    private ?object $device = null;

    // The caller holds the inventory write lock for the entire request.
    public function __construct(private array $scope, private object $product, private Collection $locations, private int $actor, private string $requestId)
    {
        $this->key = $scope + ['product_id' => $product->id];
    }

    private function table(string $table)
    {
        return DB::table($table)->where($this->key);
    }

    private function next(string $table): int
    {
        return 1 + (int) DB::table($table)->where($this->scope)->max('number');
    }

    private function device(?int $id): void
    {
        InventoryTree::ensure(($this->product->tracking === 'individual') === ($id !== null), 'Bireysel takipte cihaz seçin.');
        if ($id !== null) {
            $this->device = $this->table('product_instances')->where('id', $id)->lockForUpdate()->firstOrFail();
        }
    }

    private function place(?int $id): void
    {
        abort_unless($id && $this->locations->has($id), 404);
    }

    private function balance(int $location): object
    {
        $this->place($location);
        $slot = $this->device ? 'D'.$this->device->id : 'L'.$location;
        $row = $this->table('stock_balances')->where('slot', $slot)->lockForUpdate()->first();

        return $row ?? (object) ($this->key + ['slot' => $slot, 'location_id' => $location, 'device_id' => $this->device?->id] + array_fill_keys(StockMath::BUCKETS, '0.0000'));
    }

    private function adjust(int $location, string $bucket, string $delta): array
    {
        $row = $this->balance($location);
        if ($this->device && str_starts_with($delta, '-')) {
            InventoryTree::ensure($location === $row->location_id, 'Cihaz kaynak konumunda değil.');
        }
        $before = (string) $row->$bucket;
        $after = bcadd($before, $delta, 4);
        InventoryTree::ensure(bccomp($after, '0', 4) >= 0, 'Yetersiz stok. İşlem geri alındı.');
        InventoryTree::ensure(bccomp($after, '99999999999999.9999', 4) <= 0, 'Bakiye sınırı aşıldı.');
        $row->$bucket = $after;
        $row->location_id = $location;
        if ($this->device) {
            InventoryTree::ensure(bccomp(StockMath::totals([$row], null)['owned'], '1', 4) <= 0, 'Cihaz zaten stokta.');
            if (! str_starts_with($delta, '-')) {
                $this->table('product_instances')->where('id', $this->device->id)->update(['location_id' => $location]);
            }
        } else {
            DB::table('product_locations')->updateOrInsert($this->key + ['location_id' => $location], []);
        }
        if (isset($row->id)) {
            $this->table('stock_balances')->where('id', $row->id)->update([$bucket => $after, 'location_id' => $location]);
        } else {
            DB::table('stock_balances')->insert((array) $row);
        }

        return [$before, $after];
    }

    private function post(string $action, string $qty, ?int $from, ?int $to, string $reason, string $debit = 'available', string $credit = 'available', array $extra = []): int
    {
        InventoryTree::ensure(! $this->device || bccomp($qty, '1', 4) === 0, 'Cihaz başına tek birim işlenir.');
        $data = $this->key + ['number' => $this->next('stock_movements'), 'actor_id' => $this->actor, 'request_id' => $this->requestId,
            'device_id' => $this->device?->id, 'action' => $action, 'quantity' => $qty, 'unit' => $this->product->unit, 'reason' => $reason] + $extra;
        if ($from !== null) {
            [$before,$after] = $this->adjust($from, $debit, '-'.$qty);
            $data += ['source_id' => $from, 'source_bucket' => $debit, 'source_before' => $before, 'source_after' => $after];
        }
        if ($to !== null) {
            [$before,$after] = $this->adjust($to, $credit, $qty);
            $data += ['destination_id' => $to, 'destination_bucket' => $credit, 'destination_before' => $before, 'destination_after' => $after];
        }
        $movement = DB::table('stock_movements')->insertGetId($data);
        DB::table('products')->where($this->scope)->where('id', $this->product->id)->increment('version');

        return $movement;
    }

    public function apply(array $line): void
    {
        $action = $line['action'];
        if (in_array($action, ['project', 'reserve', 'release', 'use_reserved', 'lend', 'return', 'maintenance', 'calibration'], true)) {
            $this->assignment($line);

            return;
        }
        if ($action === 'rules') {
            $this->rules($line);

            return;
        }
        if ($action === 'reverse') {
            $this->reverse($line);

            return;
        }
        if (in_array($action, ['approve', 'reject'], true)) {
            $this->review($line);

            return;
        }
        $this->device($line['device_id'] ?? null);
        $place = (int) ($line['location_id'] ?? 0);
        $this->place($place);
        $pack = $this->table('stock_rules')->value('pack_size');
        $qty = StockMath::amount($line['quantity'] ?? '', $this->product, $line['unit'] ?? null, $pack, $action === 'count');
        $reason = $line['reason'];
        if ($action === 'count') {
            $this->count($place, $qty, $reason, $line['cutoff'] ?? -1);

            return;
        }
        $extra = ['document' => $line['document'] ?? null];
        $bucket = $line['bucket'] ?? 'available';
        if (in_array($action, ['in', 'initial', 'purchase'], true)) {
            if ($action === 'initial') {
                InventoryTree::ensure(! $this->table('stock_movements')->where('destination_id', $place)->where('device_id', $this->device?->id)->exists(), 'Bu konum için ilk giriş zaten yapılmış.');
            }
            if ($action === 'purchase') {
                $purchase = $this->table('purchases')->where('id', $line['purchase_id'] ?? 0)->firstOrFail();
                InventoryTree::ensure(bccomp($qty, $purchase->quantity, 4) === 0, 'Giriş miktarı satın alma kaydıyla aynı olmalıdır.');
                abort_if($this->table('stock_movements')->where('purchase_id', $purchase->id)->exists(), 409);
                $extra['purchase_id'] = $purchase->id;
            }
            $this->post($action, $qty, null, $place, $reason, 'available', $bucket, $extra);
        } elseif ($action === 'transfer') {
            $to = (int) ($line['destination_id'] ?? 0);
            $this->place($to);
            InventoryTree::ensure($place !== $to, 'İki farklı konum seçin.');
            $this->post($action, $qty, $place, $to, $reason, $bucket, $bucket, $extra);
        } elseif (in_array($action, ['fault', 'repair'], true)) {
            $this->post($action, $qty, $place, $place, $reason, $action === 'fault' ? 'available' : 'faulty', $action === 'fault' ? 'faulty' : 'available', $extra);
        } else {
            InventoryTree::ensure(in_array($action, ['out', 'sale', 'donation', 'scrap', 'loss', 'consume'], true), 'Geçersiz işlem.');
            if ($action === 'consume') {
                InventoryTree::ensure($this->product->kind === 'consumable' && $bucket === 'available', 'Yalnız kullanılabilir sarf malzemesi tüketilebilir.');
            }
            $this->post($action, $qty, $place, null, $reason, $bucket, 'available', $extra);
        }
    }

    private function reverse(array $line): void
    {
        $original = $this->table('stock_movements')->where('id', $line['movement_id'] ?? 0)->firstOrFail();
        abort_if($original->reverse_of || $this->table('stock_movements')->where('reverse_of', $original->id)->exists(), 409);
        $this->device($original->device_id);
        if ($this->device) {
            abort_if($this->table('stock_movements')->where('device_id', $this->device->id)->where('number', '>', $original->number)
                ->whereNull('reverse_of')->whereNotIn('id', $this->table('stock_movements')->whereNotNull('reverse_of')->select('reverse_of'))->exists(), 409);
        }
        $movement = $this->post('reverse', (string) $original->quantity, $original->destination_id, $original->source_id, $line['reason'],
            $original->destination_bucket ?? 'available', $original->source_bucket ?? 'available', ['reverse_of' => $original->id]);
        $this->reverseAssignment($original, $movement);
    }

    private function count(int $place, string $observed, string $reason, int $cutoff): void
    {
        $row = $this->balance($place);
        abort_if((int) $this->table('stock_movements')->max('number') !== $cutoff, 409);
        if ($this->device) {
            InventoryTree::ensure($row->location_id === $place && bccomp($observed, '1', 4) <= 0, 'Cihaz konumu veya sayısı geçersiz.');
        }
        $pending = $this->table('stock_counts')->where('status', 'pending')->where('device_id', $this->device?->id);
        if (! $this->device) {
            $pending->where('location_id', $place);
        }
        abort_if($pending->exists(), 409);
        $expected = StockMath::totals([$row], null)['physical'];
        InventoryTree::ensure(bccomp($expected, '99999999999999.9999', 4) <= 0, 'Sayım sınırı aşıldı.');
        $diff = bcsub($observed, $expected, 4);
        DB::table('stock_counts')->insert($this->key + ['location_id' => $place, 'device_id' => $this->device?->id, 'number' => $this->next('stock_counts'),
            'request_id' => $this->requestId, 'actor_id' => $this->actor, 'cutoff' => $cutoff, 'reason' => $reason, 'observed' => $observed, 'expected' => $expected,
            'difference' => $diff, 'status' => bccomp($diff, '0', 4) === 0 ? 'matched' : 'pending']);
    }

    private function review(array $line): void
    {
        $count = $this->table('stock_counts')->where('id', $line['count_id'] ?? 0)->lockForUpdate()->firstOrFail();
        abort_unless($count->status === 'pending', 409);
        $approve = $line['action'] === 'approve';
        if ($approve) {
            $this->device($count->device_id);
            if ($this->device) {
                abort_if($this->table('stock_movements')->where('device_id', $this->device->id)->where('number', '>', $count->cutoff)->exists(), 409);
            }
            $negative = bccomp($count->difference, '0', 4) < 0;
            $bucket = $line['bucket'] ?? 'available';
            $this->post('adjust', ltrim((string) $count->difference, '-'), $negative ? $count->location_id : null, $negative ? null : $count->location_id,
                $line['reason'], $bucket, $bucket, ['count_id' => $count->id]);
        }
        $this->table('stock_counts')->where('id', $count->id)->update(['reviewer_id' => $this->actor, 'reviewed_at' => now(), 'status' => $approve ? 'approved' : 'rejected']);
    }

    private function rules(array $line): void
    {
        $data = [];
        $prev = '0';
        foreach (['critical', 'minimum', 'target', 'maximum', 'pack_size'] as $key) {
            $value = $line[$key] ?? null;
            if ($value !== null) {
                $value = StockMath::amount($value, $this->product, null, null, $key !== 'pack_size');
                if ($key !== 'pack_size') {
                    InventoryTree::ensure(bccomp($prev, $value, 4) <= 0, 'Eşikler kritik ≤ minimum ≤ hedef ≤ maksimum sırasını izlemelidir.');
                    $prev = $value;
                }
            }
            $data[$key] = $value;
        }
        DB::table('stock_rules')->updateOrInsert($this->key, $data);
    }
}
