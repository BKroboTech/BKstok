<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryTree
{
    public const TYPES = ['text', 'integer', 'decimal', 'quantity', 'boolean', 'select', 'multiselect', 'date', 'range', 'url', 'file'];

    public const ICONS = ['Folder', 'Cpu', 'Wrench', 'Cable', 'Box', 'Layers', 'Battery', 'Lightbulb'];

    public function __construct(public readonly array $scope, public readonly string $table)
    {
        abort_unless(in_array($table, ['locations', 'categories'], true), 404);
    }

    public function query()
    {
        return DB::table($this->table)->where($this->scope)->whereNull('deleted_at');
    }

    public static function ensure(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['structure' => __($message)]);
        }
    }

    public function listing(object $actor): array
    {
        $admin = $actor->role === 'admin';
        $rows = $this->query()->orderBy('position')->orderBy('name')->orderBy('id')->get();
        $allowed = $admin ? [] : DB::table($this->table.'_access')->where($this->scope)
            ->where('user_id', $actor->user_id)->pluck('node_id')->flip()->all();
        $children = [];
        foreach ($rows as $row) {
            if (! $admin && ($row->archived || ! isset($allowed[$row->id]))) {
                continue;
            }
            $children[$row->parent_id ?? 0][] = $row;
        }
        $result = [];
        $walk = function ($parent, $path, $inherited) use (&$walk, &$result, $children) {
            foreach ($children[$parent] ?? [] as $row) {
                $item = (array) $row;
                unset($item['deleted_at'],$item['workspace_id'],$item['inventory_id']);
                $item['archived'] = (bool) $row->archived;
                $fields = $inherited;
                $label = $row->name;
                if ($this->table === 'locations') {
                    $item['code'] = $row->box_number ? 'K'.str_pad((string) $row->box_number, 2, '0', STR_PAD_LEFT) : null;
                    if ($item['code']) {
                        $label = $item['code'].' · '.$label;
                    }
                } else {
                    $item['fields'] = json_decode($row->fields, true);
                    $item['tags'] = json_decode($row->tags, true);
                    foreach ($item['fields'] as $field) {
                        self::ensure(! isset($fields[$field['key']]), 'Üst ve alt kategorilerde aynı alan anahtarı kullanılamaz.');
                        $fields[$field['key']] = $field;
                    }
                    $item['effective'] = array_values($fields);
                }
                $item['depth'] = count($path);
                self::ensure(count($path) < 64, 'Ağaç en fazla 64 seviye olabilir.');
                $item['path'] = implode(' / ', [...$path, $label]);
                $result[] = $item;
                $walk($row->id, [...$path, $label], $fields);
            }
        };
        $walk(0, [], []);
        if ($admin) {
            self::ensure(count($rows) === count($result), 'Döngü veya geçersiz üst kayıt.');
        }

        return $result;
    }

    public function permissions(int $node): array
    {
        $ids = DB::table($this->table.'_access')->where($this->scope)->where('node_id', $node)->pluck('user_id');

        return DB::table('inventory_members as m')->join('users as u', 'm.user_id', '=', 'u.id')
            ->where($this->scope)->where('m.role', '!=', 'admin')->get(['m.user_id', 'u.username'])
            ->map(fn ($u) => ['id' => $u->user_id, 'username' => $u->username, 'allowed' => $ids->contains($u->user_id)])->all();
    }
}
