<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;

final class InventoryVault
{
    public const TABLES = ['inventory_members', 'membership_events', 'categories', 'categories_access', 'locations', 'locations_access', 'structure_events', 'products', 'product_locations', 'product_instances', 'purchases', 'product_events', 'stock_requests', 'stock_rules', 'stock_balances', 'stock_counts', 'stock_movements', 'media_files', 'import_reviews', 'projects', 'stock_assignments', 'assignment_events', 'service_records', 'inventory_audit'];

    private const MAGIC = "BKS9\x01";

    public const LIMIT = 33554432;

    private int $bytes = 0;

    public function __construct(private array $scope) {}

    private function key(string $password, string $salt): string
    {
        return sodium_crypto_pwhash(32, $password, $salt, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
    }

    private function schema(): array
    {
        $tables = [];
        foreach (self::TABLES as $table) {
            $tables[$table] = Schema::getColumnListing($table);
        }

        return $tables;
    }

    private function check(bool $ok): void
    {
        InventoryTree::ensure($ok, 'Yedek parolası, kapsam, boyut, sürüm veya bütünlük doğrulanamadı.');
    }

    private function write($out, string $bytes): void
    {
        $this->bytes += strlen($bytes);
        $this->check($this->bytes <= self::LIMIT && fwrite($out, $bytes) === strlen($bytes));
    }

    private function media(object $row, string $part): string
    {
        $this->check(in_array($row->subject, ['device', 'location', 'product'], true) && is_numeric($row->subject_id) && Str::isUuid($row->id));

        return 'media/'.$this->scope['workspace_id'].'/'.$this->scope['inventory_id'].'/'.$row->subject.'/'.$row->subject_id.'/'.$row->id.'/'.$part;
    }

    private function parts(object $row): array
    {
        return str_starts_with($row->mime, 'image/') ? ['original', '256', '512', '1024'] : ['original'];
    }

    public function create(string $password, string $path): array
    {
        $this->bytes = 0;
        $out = tmpfile();
        abort_unless($out, 500);
        try {
            $salt = random_bytes(16);
            [$state,$header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key($password, $salt));
            $this->write($out, self::MAGIC.$salt.$header);
            $push = function (string $plain, bool $last = false) use (&$state, $out) {
                $this->check(strlen($plain) <= 12582912);
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $plain, '', $last ? 3 : 0);
                $this->write($out, pack('N', strlen($cipher)).$cipher);
            };
            $schema = $this->schema();
            $summary = DB::transaction(function () use ($push, $schema) {
                $inv = DB::table('inventories')->where('workspace_id', $this->scope['workspace_id'])->where('id', $this->scope['inventory_id'])->lockForUpdate()->firstOrFail();
                $push(json_encode(['scope' => $this->scope, 'schema' => $schema, 'inventory' => $inv, 'time' => now()->toIso8601String()], JSON_THROW_ON_ERROR));
                $rows = 0;
                $files = 0;
                foreach (self::TABLES as $table) {
                    foreach (DB::table($table)->where($this->scope)->cursor() as $row) {
                        $push(json_encode([$table, $row], JSON_THROW_ON_ERROR));
                        $rows++;
                        if ($table === 'media_files') {
                            foreach ($this->parts($row) as $part) {
                                $bytes = Storage::disk('local')->get($this->media($row, $part));
                                $this->check(is_string($bytes) && $bytes !== '' && ($part !== 'original' || hash_equals($row->sha256, hash('sha256', $bytes))));
                                $push($bytes);
                                $files++;
                            }
                        }
                    }
                }
                $summary = compact('rows', 'files');
                $push(json_encode($summary), true);

                return $summary;
            });
            rewind($out);
            abort_unless(Storage::disk('local')->put($path, $out, 'private'), 500);

            return $summary + ['bytes' => $this->bytes];
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
        }
    }

    public function restore($in, string $password): array
    {
        $this->bytes = 0;
        $read = function (int $n) use ($in) {
            $this->bytes += $n;
            $this->check($n > 0 && $this->bytes <= self::LIMIT);
            $s = fread($in, $n);
            $this->check(is_string($s) && strlen($s) === $n);

            return $s;
        };
        $this->check($read(5) === self::MAGIC);
        $salt = $read(16);
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($read(24), $this->key($password, $salt));
        $pull = function () use (&$state, $read) {
            $n = unpack('N', $read(4))[1];
            $this->check($n >= 17 && $n <= 12582929);
            $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $read($n));
            $this->check($result !== false && in_array($result[1], [0, 3], true));

            return $result;
        };
        [$meta,$tag] = $pull();
        $meta = json_decode($meta, true);
        $schema = $this->schema();
        $legacy = $schema;
        $legacy['media_files'] = array_values(array_diff($legacy['media_files'], ['purchase_id']));
        if (($meta['schema'] ?? null) === $legacy) {
            $schema = $legacy;
        }
        $this->check($tag === 0 && ($meta['scope'] ?? null) === $this->scope && ($meta['schema'] ?? null) === $schema && ($meta['inventory']['id'] ?? null) === $this->scope['inventory_id'] && ($meta['inventory']['workspace_id'] ?? null) === $this->scope['workspace_id']);
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA temp_store=MEMORY');
        $db->beginTransaction();
        $db->exec('CREATE TABLE inventories(id TEXT PRIMARY KEY,workspace_id TEXT,name TEXT)');
        $db->prepare('INSERT INTO inventories VALUES(?,?,?)')->execute([$meta['inventory']['id'], $meta['inventory']['workspace_id'], $meta['inventory']['name']]);
        $db->exec('CREATE TABLE restored_files(path TEXT PRIMARY KEY,content BLOB)');
        $statements = [];
        foreach ($schema as $table => $columns) {
            $db->exec('CREATE TABLE "'.$table.'" ("'.implode('" TEXT,"', $columns).'" TEXT)');
            $statements[$table] = $db->prepare('INSERT INTO "'.$table.'" VALUES ('.implode(',', array_fill(0, count($columns), '?')).')');
        }
        $rows = 0;
        $files = 0;
        while (true) {
            [$raw,$tag] = $pull();
            $value = json_decode($raw, true);
            if ($tag === 3) {
                $this->check($value === compact('rows', 'files') && fread($in, 1) === '');
                break;
            }
            $this->check(is_array($value) && count($value) === 2 && isset($value[0],$value[1]) && is_string($value[0]) && isset($schema[$value[0]]) && is_array($value[1]));
            [$table,$row] = $value;
            $this->check(array_keys($row) === $schema[$table] && $row['workspace_id'] === $this->scope['workspace_id'] && $row['inventory_id'] === $this->scope['inventory_id']);
            if ($table === 'stock_balances') {
                foreach (['available', 'faulty', 'reserved', 'loaned'] as $bucket) {
                    $amount = $row[$bucket];
                    $this->check(is_numeric($amount) && is_finite((float) $amount) && $amount >= 0);
                }
            }
            foreach ($row as $v) {
                $this->check(is_scalar($v) || $v === null);
            }
            $statements[$table]->execute(array_values($row));
            $rows++;
            if ($table === 'media_files') {
                foreach ($this->parts((object) $row) as $part) {
                    [$bytes,$tag] = $pull();
                    $this->check($tag === 0 && ($part !== 'original' || hash_equals($row['sha256'], hash('sha256', $bytes))));
                    $stmt = $db->prepare('INSERT INTO restored_files VALUES(?,?)');
                    $stmt->bindValue(1, $this->media((object) $row, $part));
                    $stmt->bindValue(2, $bytes, PDO::PARAM_LOB);
                    $stmt->execute();
                    $files++;
                }
            }
        }
        $db->commit();
        $this->check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok');
        $this->check((int) $db->query('SELECT COUNT(*) FROM restored_files')->fetchColumn() === $files);
        $this->check(! $db->query('SELECT 1 FROM stock_balances b
            LEFT JOIN products p ON b.product_id=p.id
            LEFT JOIN locations l ON b.location_id=l.id
            LEFT JOIN product_instances i ON b.device_id=i.id AND b.product_id=i.product_id
            WHERE p.id IS NULL OR l.id IS NULL OR (b.device_id IS NOT NULL AND i.id IS NULL)
            LIMIT 1')->fetchColumn());
        if (in_array('purchase_id', $schema['media_files'], true)) {
            $this->check(! (int) $db->query("SELECT COUNT(*) FROM media_files m LEFT JOIN purchases p ON p.id=m.purchase_id AND p.product_id=m.subject_id WHERE m.purchase_id IS NOT NULL AND (p.id IS NULL OR m.subject!='product' OR m.kind NOT IN ('invoice','warranty'))")->fetchColumn());
        }
        $products = (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();

        return compact('rows', 'files', 'products');
    }
}
