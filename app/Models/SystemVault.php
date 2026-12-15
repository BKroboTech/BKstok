<?php

namespace App\Models;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class SystemVault
{
    private const TABLES = ['users', 'workspaces', 'workspace_members', 'inventories', ...InventoryVault::TABLES, 'ai_profiles', 'ai_runs', 'account_events', 'vault_cycles', 'restore_receipts', 'vault_monitors'];

    private const EXCLUDED = ['migrations', 'sessions', 'device_grants', 'trusted_devices', 'password_reset_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    private function schema(Connection $db): array
    {
        SystemStream::check(app()->runningInConsole() && app()->environment(['local', 'testing']) && $db->getDriverName() === 'mysql');
        $actual = $db->selectOne('SELECT DATABASE() AS db, @@foreign_key_checks AS checks_enabled, @@session.time_zone AS zone');
        SystemStream::check($actual->db === $db->getDatabaseName() && (int) $actual->checks_enabled === 1);
        SystemStream::check($db->getConfig('host') === '127.0.0.1' && ! $db->getConfig('unix_socket'));
        $tables = $db->getSchemaBuilder()->getTableListing(null, false);
        SystemStream::check(! array_diff($tables, [...self::TABLES, ...self::EXCLUDED]));
        $schema = ['timezone' => $actual->zone, 'migrations' => $db->table('migrations')->orderBy('migration')->pluck('migration')->all()];
        foreach (self::TABLES as $table) {
            $sql = $db->selectOne('SHOW CREATE TABLE '.$db->getQueryGrammar()->wrapTable($table))->{'Create Table'};
            SystemStream::check(str_contains($sql, 'ENGINE=InnoDB'));
            // Rolling back migration 000005 may leave this redundant non-unique index.
            if ($table === 'purchases') {
                $sql = str_replace("  KEY `purchases_product_lookup` (`workspace_id`,`inventory_id`,`product_id`),\n", '', $sql);
            }
            $schema[$table] = hash('sha256', preg_replace('/ AUTO_INCREMENT=[0-9]+/', '', $sql));
        }

        return $schema;
    }

    private function paths(array $row): array
    {
        $subject = $row['subject'];
        SystemStream::check(in_array($subject, ['product', 'location', 'device'], true) && Str::isUuid($row['id']));
        foreach (['workspace_id', 'inventory_id', 'subject_id'] as $field) {
            SystemStream::check(is_int($row[$field]) && $row[$field] > 0);
        }
        $base = "media/{$row['workspace_id']}/{$row['inventory_id']}/$subject/{$row['subject_id']}/{$row['id']}/";
        $parts = str_starts_with($row['mime'], 'image/') ? ['original', '256', '512', '1024'] : ['original'];

        return array_map(fn ($part) => $base.$part, $parts);
    }

    private function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    private function manifest(Connection $db, string $id): string
    {
        $key = config('app.key');
        SystemStream::check(is_string($key) && $key !== '');

        return $this->encode([$id, hash_hmac('sha256', $id, $key), $this->schema($db)]);
    }

    public function create(#[\SensitiveParameter] string $password): array
    {
        $db = DB::connection();
        SystemStream::check(app()->environment('testing') || app()->isDownForMaintenance());
        $id = (string) Str::uuid();
        $disk = Storage::disk('local');
        $path = "system/$id.bksafe";
        $disk->makeDirectory('system');
        $out = fopen($disk->path($path.'.part'), 'xb');
        SystemStream::check(is_resource($out));
        try {
            $stream = new SystemStream($out, $password, true);
            $summary = $db->transaction(function () use ($stream, $db, $disk, $id) {
                $stream->push($this->manifest($db, $id));
                $rows = $files = 0;
                foreach (self::TABLES as $table) {
                    $query = $db->table($table);
                    if ($table === 'stock_movements') {
                        $query->orderBy('id');
                    }
                    foreach ($query->cursor() as $record) {
                        $row = (array) $record;
                        $stream->push($this->encode($row));
                        $rows++;
                        if ($table === 'media_files') {
                            foreach ($this->paths($row) as $index => $file) {
                                $bytes = $disk->get($file);
                                SystemStream::check(is_string($bytes) && $bytes !== '' && ($index !== 0 || hash_equals($row['sha256'], hash('sha256', $bytes))));
                                $stream->push($bytes);
                                $files++;
                            }
                        }
                    }
                    $stream->push('');
                }
                $summary = compact('id', 'rows', 'files');
                $stream->push($this->encode($summary), true);

                return $summary;
            });
            SystemStream::check(fflush($out) && fsync($out));
        } catch (Throwable $e) {
            fclose($out);
            $disk->delete($path.'.part');
            throw $e;
        }
        fclose($out);
        SystemStream::check(! $disk->exists($path) && $disk->move($path.'.part', $path));

        return $summary;
    }

    public function restore(string $id, #[\SensitiveParameter] string $password, Connection $target): array
    {
        SystemStream::check(Str::isUuid($id) && preg_match('/^bkstok_restore_[a-f0-9]{16}$/D', $target->getDatabaseName()) && $target->getDatabaseName() !== config('database.connections.mysql.database') && $target->transactionLevel() === 0);
        SystemStream::check($target->getConfig('host') === '127.0.0.1' && ! $target->getConfig('unix_socket'));
        $disk = Storage::disk('local');
        $path = "system/$id.bksafe";
        $in = $disk->readStream($path);
        SystemStream::check(is_resource($in));
        $receipt = (string) Str::uuid();
        $root = "restores/$receipt";
        $readyToCommit = false;
        SystemStream::check(! $disk->directoryExists($root));
        try {
            $stream = new SystemStream($in, $password, false);
            SystemStream::check(hash_equals($this->manifest($target, $id), $stream->pull()));

            return $target->transaction(function () use ($target, $disk, $path, $id, $stream, $receipt, $root, &$readyToCommit) {
                foreach ([...self::TABLES, ...self::EXCLUDED] as $table) {
                    if ($table !== 'migrations') {
                        SystemStream::check(! $target->table($table)->lockForUpdate()->first());
                    }
                }
                $rows = $files = 0;
                foreach (self::TABLES as $table) {
                    $columns = $target->getSchemaBuilder()->getColumnListing($table);
                    $links = [];
                    $count = 0;
                    while (($raw = $stream->pull()) !== '') {
                        $row = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
                        SystemStream::check(array_keys($row) === $columns);
                        if (in_array($table, ['categories', 'locations'], true)) {
                            foreach (['parent_id', 'merged_into'] as $field) {
                                if (isset($row[$field])) {
                                    $links[$row['id']][$field] = $row[$field];
                                    $row[$field] = null;
                                }
                            }
                        }
                        if ($table === 'users' && $row['otp_secret'] !== null) {
                            Crypt::decryptString($row['otp_secret']);
                        }
                        if ($table === 'ai_profiles' && $row['credential'] !== null) {
                            Crypt::decryptString($row['credential']);
                        }
                        if ($table === 'users') {
                            $row['remember_token'] = null;
                            $row['session_version']++;
                        }
                        if ($table === 'stock_balances') {
                            foreach (['available', 'faulty', 'reserved', 'loaned'] as $bucket) {
                                SystemStream::check(bccomp((string) $row[$bucket], '0', 4) >= 0);
                            }
                        }
                        $target->table($table)->insert($row);
                        $count++;
                        if ($table === 'media_files') {
                            $subject = match ($row['subject']) {
                                'product' => 'products','location' => 'locations','device' => 'product_instances'
                            };
                            SystemStream::check($target->table($subject)->where(['id' => $row['subject_id'], 'workspace_id' => $row['workspace_id'], 'inventory_id' => $row['inventory_id']])->exists());
                            foreach ($this->paths($row) as $index => $file) {
                                $bytes = $stream->pull();
                                $hash = hash('sha256', $bytes);
                                SystemStream::check($bytes !== '' && ($index !== 0 || hash_equals($row['sha256'], $hash)));
                                SystemStream::check($disk->put("$root/$file", $bytes, 'private') && hash_equals($hash, hash_file('sha256', $disk->path("$root/$file"))));
                                $files++;
                            }
                        }
                    }
                    foreach ($links as $node => $values) {
                        SystemStream::check($target->table($table)->where('id', $node)->update($values) === 1);
                    }
                    SystemStream::check($target->table($table)->count() === $count);
                    $rows += $count;
                }
                $summary = compact('id', 'rows', 'files');
                SystemStream::check($stream->pull(true) === $this->encode($summary));
                $target->table('restore_receipts')->insert(['id' => $receipt, 'archive_id' => $id, 'sha256' => hash_file('sha256', $disk->path($path)), 'row_count' => $rows, 'file_count' => $files]);

                $readyToCommit = true;

                return $summary + compact('receipt');
            });
        } catch (Throwable $e) {
            // A lost connection during commit can leave its outcome uncertain.
            if (! $readyToCommit && $disk->directoryExists($root)) {
                $disk->deleteDirectory($root);
            }
            throw $e;
        } finally {
            fclose($in);
        }
    }
}
