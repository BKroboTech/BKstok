<?php

namespace App\Models;

use Illuminate\Support\Facades\Validator;
use ZipArchive;

final class ExchangePackage
{
    private static function check(bool $ok): void
    {
        InventoryTree::ensure($ok, 'Paket içeriği, dosya listesi, kaynak veya bütünlük doğrulanamadı.');
    }

    private static function decode(string $text): array
    {
        try {
            $obj = json_decode($text, false, 20, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException) {
            self::check(false);
        }
        self::check(is_object($obj));
        foreach (['files', 'sources', 'attributes'] as $k) {
            if (property_exists($obj, $k)) {
                self::check(is_array($obj->$k) && count($obj->$k) <= 250);
                foreach ($obj->$k as $v) {
                    self::check(is_object($v));
                    if (property_exists($v, 'value')) {
                        self::check(! is_object($v->value));
                    } if (property_exists($v, 'source_ids')) {
                        self::check(is_array($v->source_ids));
                    }
                }
            }
        }

        return json_decode($text, true, 20, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    }

    public static function attachmentKind(string $attachment): string
    {
        return match ($attachment) {
            'images/photo.webp' => 'photo','images/manufacturer.webp' => 'manufacturer',
            'documents/manual.pdf' => 'manual','documents/datasheet.pdf' => 'datasheet','documents/drawing.pdf' => 'drawing','documents/diagram.pdf' => 'diagram',
            default => str_starts_with($attachment, 'images/') ? 'ai' : 'other',
        };
    }

    public static function read(string $path, ?string $attachment = null): array
    {
        $zip = new ZipArchive;
        self::check($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) === true);
        $data = [];
        $total = 0;
        try {
            self::check($zip->numFiles >= 3 && $zip->numFiles <= 35);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                self::check(! isset($data[$name]) && preg_match('~^(?:(?:manifest|product|sources)\.json|images/[A-Za-z0-9_-]{1,100}\.(?:jpg|jpeg|png|webp)|documents/[A-Za-z0-9_-]{1,100}\.pdf)$~D', $name) === 1);
                self::check($zip->getExternalAttributesIndex($i, $os, $attrs) && ($os !== ZipArchive::OPSYS_UNIX || in_array(($attrs >> 16) & 0170000, [0, 0100000], true)));
                $n = $stat['size'];
                $total += $n;
                self::check($n > 0 && $n <= (str_ends_with($name, '.json') ? 262144 : 2097152) && $total <= 8388608 && $n <= max(1, $stat['comp_size']) * 150 && $stat['encryption_method'] === 0 && in_array($stat['comp_method'], [0, 8], true));
                $bytes = $zip->getFromIndex($i, $n + 1);
                self::check(is_string($bytes) && strlen($bytes) === $n);
                $data[$name] = $bytes;
            }
        } finally {
            $zip->close();
        }
        self::check(isset($data['manifest.json'],$data['product.json'],$data['sources.json']));
        $manifest = self::decode($data['manifest.json']);
        unset($data['manifest.json']);
        self::check(($manifest['schema_version'] ?? null) === '1.0-draft' && count($manifest['files'] ?? []) === count($data));
        $seen = [];
        $attachments = [];
        foreach ($manifest['files'] as $f) {
            $name = $f['path'] ?? null;
            self::check(is_string($name) && isset($data[$name]) && ! isset($seen[$name]) && hash('sha256', $data[$name]) === ($f['sha256'] ?? null));
            $seen[$name] = $f['sha256'];
            if (str_contains($name, '/')) {
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data[$name]);
                self::check($mime === ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$ext]);
                if ($ext === 'pdf') {
                    self::check(str_starts_with($data[$name], '%PDF-') && str_ends_with(rtrim($data[$name]), '%%EOF') && ! preg_match('~/(JavaScript|JS|Launch|EmbeddedFile|OpenAction|RichMedia)\b~i', $data[$name]));
                } else {
                    $size = @getimagesizefromstring($data[$name]);
                    self::check($size && $size[0] * $size[1] <= 16000000);
                }
                $attachments[] = $f['path'];
            }
        }
        $p = self::decode($data['product.json']);
        $s = self::decode($data['sources.json']);
        Validator::make(['p' => $p, 's' => $s], [
            'p' => 'array:name,brand,model,mpn,barcode,attributes,category,ocr_text',
            'p.name' => 'required|string|max:180', 'p.brand' => 'nullable|string|max:180', 'p.model' => 'nullable|string|max:180', 'p.category' => 'nullable|string|max:180', 'p.mpn' => 'nullable|string|max:180', 'p.barcode' => 'nullable|string|max:180', 'p.ocr_text' => 'nullable|string|max:8000',
            'p.attributes' => 'present|array|list|max:50', 'p.attributes.*' => 'array:name,value,verification,source_ids,unit',
            'p.attributes.*.name' => 'required|string|distinct|max:100', 'p.attributes.*.value' => 'present', 'p.attributes.*.unit' => 'nullable|string|max:24',
            'p.attributes.*.verification' => 'required|in:manufacturer,label,user,reference,ai_estimate,conflicting,unknown',
            'p.attributes.*.source_ids' => 'sometimes|array|list|max:30', 'p.attributes.*.source_ids.*' => 'required|string|max:80',
            's' => 'array:sources', 's.sources' => 'present|array|list|max:100', 's.sources.*' => 'array:id,url,type,description',
            's.sources.*.id' => 'required|string|distinct|max:80', 's.sources.*.url' => 'sometimes|url:http,https|max:1000',
            's.sources.*.type' => 'sometimes|in:user,label,manufacturer,reference', 's.sources.*.description' => 'sometimes|string|max:500',
        ])->validate();
        foreach ($s['sources'] as $src) {
            self::check(isset($src['url']) || (in_array($src['type'] ?? null, ['label', 'user'], true) && filled($src['description'] ?? null)));
        }
        $ids = array_column($s['sources'], 'id');
        foreach ($p['attributes'] as $a) {
            self::check(! array_diff($a['source_ids'] ?? [], $ids));
            $v = $a['value'];
            self::check($v === null || (is_scalar($v) && strlen((string) $v) <= 2000 && (! is_float($v) || is_finite($v))) || (is_array($v) && array_is_list($v) && count($v) <= 100 && collect($v)->every(fn ($x) => is_string($x) && strlen($x) <= 2000)));
        }
        ksort($seen);

        if ($attachment !== null) {
            self::check(in_array($attachment, $attachments, true));
        }

        return ($attachment === null ? [] : ['content' => $data[$attachment]]) + ['product' => $p, 'sources' => $s['sources'], 'attachments' => $attachments, 'hashes' => $seen];
    }

    public static function make(array $product, array $sources, array $attachments = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bks');
        abort_if($path === false, 500);
        try {
            $zip = new ZipArchive;
            abort_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
            $files = [];
            foreach (['product.json' => $product, 'sources.json' => ['sources' => $sources]] as $name => $obj) {
                $raw = json_encode($obj, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                self::check(strlen($raw) <= 262144);
                $zip->addFromString($name, $raw);
                $zip->setCompressionName($name, ZipArchive::CM_STORE);
                $files[] = ['path' => $name, 'sha256' => hash('sha256', $raw)];
            }
            foreach ($attachments as $name => $bytes) {
                self::check(is_string($name) && str_contains($name, '/') && is_string($bytes) && strlen($bytes) <= 2097152);
                self::check($zip->addFromString($name, $bytes) && $zip->setCompressionName($name, ZipArchive::CM_STORE));
                $files[] = ['path' => $name, 'sha256' => hash('sha256', $bytes)];
            }
            $zip->addFromString('manifest.json', json_encode(['schema_version' => '1.0-draft', 'files' => $files]));
            abort_unless($zip->close(), 500);
            self::read($path);

            return file_get_contents($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
