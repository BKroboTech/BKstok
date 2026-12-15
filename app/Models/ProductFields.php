<?php

namespace App\Models;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class ProductFields
{
    public static function prepare(array $template, array $values, array $custom): string
    {
        $index = array_column($template, null, 'key');
        $output = [];
        foreach ($custom as $field) {
            Validator::make(['f' => $field], [
                'f' => 'array:key,label,type,unit,options',
                'f.key' => ['required', 'regex:/^[a-z][a-z0-9_]{0,49}$/D'],
                'f.label' => 'required|string|max:100', 'f.type' => ['required', Rule::in(InventoryTree::TYPES)],
                'f.unit' => 'nullable|string|max:24', 'f.options' => 'sometimes|array|list|max:100',
                'f.options.*' => 'required|string|distinct|max:80',
            ])->validate();
            InventoryTree::ensure(! isset($index[$field['key']]), 'Teknik alan anahtarları benzersiz olmalıdır.');
            InventoryTree::ensure(($field['type'] === 'quantity') === filled($field['unit'] ?? null), 'Birim bilgisini kontrol edin.');
            InventoryTree::ensure(in_array($field['type'], ['select', 'multiselect']) === ! empty($field['options']), 'Seçenekleri kontrol edin.');
            $index[$field['key']] = $field + ['custom' => true];
        }
        InventoryTree::ensure(! array_diff_key($values, $index), 'Kategori şablonu değişmiş. Alanları kontrol edin.');
        foreach ($index as $key => $definition) {
            $value = $values[$key] ?? null;
            if ($value !== null) {
                $decimal = ['string', 'regex:/^-?\d{1,24}(\.\d{1,12})?$/D'];
                $rules = match ($definition['type']) {
                    'integer' => ['string', 'regex:/^-?\d{1,24}$/D'],
                    'decimal','quantity' => $decimal,
                    'boolean' => ['string', Rule::in(['yes', 'no'])],
                    'select' => ['string', Rule::in($definition['options'])],
                    'multiselect' => ['array', 'list', 'max:100'],
                    'date' => ['date_format:Y-m-d'],
                    'range' => ['array', 'list', 'size:2'],
                    'url' => ['string', 'url:http,https', 'max:1024'],
                    'file' => ['prohibited'],
                    default => ['string', 'max:2000']
                };
                $validation = ['value' => $rules];
                if ($definition['type'] === 'multiselect') {
                    $validation['value.*'] = ['required', 'string', 'distinct', Rule::in($definition['options'])];
                }
                if ($definition['type'] === 'range') {
                    $validation['value.*'] = ['required', ...$decimal];
                }
                Validator::make(['value' => $value], $validation)->validate();
                if ($definition['type'] === 'range') {
                    InventoryTree::ensure(bccomp($value[0], $value[1], 12) <= 0, 'Aralık başlangıcı bitişten büyük olamaz.');
                }
            }
            $output[] = $definition + ['value' => $value];
        }

        return json_encode($output,JSON_THROW_ON_ERROR);
    }
}
