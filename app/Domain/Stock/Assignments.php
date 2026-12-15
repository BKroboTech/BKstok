<?php

namespace App\Domain\Stock;

use App\Models\InventoryTree;
use App\Models\StockMath;
use Illuminate\Support\Facades\DB;

trait Assignments
{
    private function assignmentEvent(int $id, int $movement): void
    {
        DB::table('assignment_events')->insert($this->key + ['assignment_id' => $id, 'movement_id' => $movement]);
    }

    private function assignment(array $line): void
    {
        $action = $line['action'];
        $reason = $line['reason'];
        $meta = ['request_id' => $this->requestId, 'actor_id' => $this->actor];
        if ($action === 'project') {
            InventoryTree::ensure(mb_strlen($reason) <= 150, 'Proje adı en fazla 150 karakterdir.');
            DB::table('projects')->insert($this->scope + $meta + ['number' => $this->next('projects'), 'name' => $reason]);

            return;
        }
        if (in_array($action, ['maintenance', 'calibration'], true)) {
            $this->device($line['device_id'] ?? null);
            $date = $line['performed_on'] ?? null;
            $due = $line['due_on'] ?? null;
            InventoryTree::ensure($date && $date <= now('Europe/Istanbul')->toDateString() && (! $due || $due > $date), 'İşlem ve sonraki kontrol tarihlerini kontrol edin.');
            DB::table('service_records')->insert($this->key + $meta + ['device_id' => $this->device?->id, 'kind' => $action, 'performed_on' => $date, 'due_on' => $due, 'reason' => $reason, 'document' => $line['document'] ?? null]);

            return;
        }
        $qty = StockMath::amount($line['quantity'] ?? '', $this->product, $line['unit'] ?? null, $this->table('stock_rules')->value('pack_size'));
        if (in_array($action, ['reserve', 'lend'], true)) {
            $this->device($line['device_id'] ?? null);
            $place = (int) ($line['location_id'] ?? 0);
            $this->place($place);
            $loan = $action === 'lend';
            $project = null;
            $photo = null;
            if ($loan) {
                InventoryTree::ensure(filled($line['borrower'] ?? null) && filled($line['due_on'] ?? null), 'Teslim alan kişi ve beklenen iade tarihi zorunludur.');
                if (! empty($line['photo_id'])) {
                    $photo = DB::table('media_files')->where($this->scope)->where('subject', $this->device ? 'device' : 'product')->where('subject_id', $this->device?->id ?? $this->product->id)->where('mime', 'like', 'image/%')->where('id', $line['photo_id'])->firstOrFail()->id;
                }
            } else {
                $project = DB::table('projects')->where($this->scope)->where('id', $line['project_id'] ?? 0)->firstOrFail()->id;
            }
            $number = 1 + (int) DB::table('stock_assignments')->where($this->scope)->where('kind', $action)->max('number');
            $id = DB::table('stock_assignments')->insertGetId($this->key + $meta + ['kind' => $action, 'number' => $number, 'device_id' => $this->device?->id, 'location_id' => $place, 'project_id' => $project, 'quantity' => $qty, 'remaining' => $qty, 'borrower' => $loan ? $line['borrower'] : null, 'due_on' => $loan ? $line['due_on'] : null, 'photo_id' => $photo, 'reason' => $reason]);
            $this->assignmentEvent($id, $this->post($action, $qty, $place, $place, $reason, 'available', $loan ? 'loaned' : 'reserved'));

            return;
        }
        $record = $this->table('stock_assignments')->where('id', $line['assignment_id'] ?? 0)->lockForUpdate()->firstOrFail();
        $return = $action === 'return';
        $consume = $action === 'use_reserved';
        InventoryTree::ensure(! $record->voided && $record->kind === ($return ? 'lend' : 'reserve') && bccomp((string) $record->remaining, $qty, 4) >= 0, 'İşlem türünü ve kalan miktarı kontrol edin.');
        InventoryTree::ensure(! $consume || $this->product->kind === 'consumable', 'Demirbaş tüketilemez. Rezervasyonu serbest bırakın.');
        $place = $record->location_id;
        $this->place($place);
        $this->device($record->device_id);
        InventoryTree::ensure((! isset($line['location_id']) || (int) $line['location_id'] === $place) && (! isset($line['device_id']) || (int) $line['device_id'] === $record->device_id), 'Konum veya cihaz kayıtla uyuşmuyor.');
        $movement = $this->post($action, $qty, $place, $consume ? null : $place, $reason, $return ? 'loaned' : 'reserved', $return ? ($line['bucket'] ?? 'available') : 'available');
        $this->table('stock_assignments')->where('id', $record->id)->update(['remaining' => bcsub((string) $record->remaining, $qty, 4)]);
        $this->assignmentEvent($record->id, $movement);
    }

    private function reverseAssignment(object $original, int $movement): void
    {
        $id = $this->table('assignment_events')->where('movement_id', $original->id)->value('assignment_id');
        if (! $id) {
            return;
        }
        $q = $this->table('stock_assignments')->where('id', $id);
        $r = $q->lockForUpdate()->firstOrFail();
        abort_if($r->voided, 409);
        if (in_array($original->action, ['reserve', 'lend'], true)) {
            abort_unless(bccomp((string) $r->remaining, (string) $r->quantity, 4) === 0, 409);
            $q->update(['voided' => true, 'remaining' => 0]);
        } else {
            $remaining = bcadd((string) $r->remaining, (string) $original->quantity, 4);
            abort_if(bccomp($remaining,(string) $r->quantity,4) > 0,409);
            $q->update(['remaining' => $remaining]);
        }
        $this->assignmentEvent($id,$movement);
    }
}
