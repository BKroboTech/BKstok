<?php

namespace App\Models;

final class MediaImage
{
    public static function heic(): bool
    {
        return extension_loaded('imagick') && in_array('HEIC', \Imagick::queryFormats('HEIC'), true);
    }

    public static function render(string $raw, string $mime, array $settings, string $path): array
    {
        abort_unless(function_exists('imagewebp'), 422, 'WebP için GD gerekli.');
        if ($mime === 'image/heic') {
            abort_unless(self::heic(), 422, 'HEIC çözücüsü yok. JPEG veya PNG seçin.');
            try {
                $heic = new \Imagick;
                $heic->setFormat('HEIC');
                $heic->pingImageBlob($raw);
                abort_if($heic->getNumberImages() !== 1 || $heic->getImageWidth() * $heic->getImageHeight() > 16000000, 422);
                $heic->clear();
                $heic->setFormat('HEIC');
                $heic->readImageBlob($raw);
                $heic->setImageFormat('png');
                $raw = $heic->getImageBlob();
                $heic->clear();
            } catch (\ImagickException) {
                abort(422, 'HEIC okunamadı.');
            }
        }
        $size = @getimagesizefromstring($raw);
        abort_unless($size && in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) && $size[0] * $size[1] <= 16000000 && max($size[0], $size[1]) <= 10000, 422, 'Geçersiz görsel veya 16 MP sınırı aşıldı.');
        $im = @imagecreatefromstring($raw);
        abort_unless($im, 422);
        $orientation = $mime === 'image/jpeg' && function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        if (in_array($orientation, [2, 4, 5, 7])) {
            imageflip($im, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3,4 => 180,5,8 => 90,6,7 => 270,default => 0
        };
        $angle = ($angle + 360 - ($settings['rotation'] ?? 0)) % 360;
        if ($angle) {
            $im = imagerotate($im, $angle, 0);
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if (! empty($settings['crop'])) {
            $w = $h = min($w, $h);
        }
        $result = [];
        foreach ([1024, 512, 256] as $n) {
            $out = imagecreatetruecolor($n, $n);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            $ratio = $n / max($w, $h);
            $x = max(1, round($w * $ratio));
            $y = max(1, round($h * $ratio));
            imagecopyresampled($out, $im, intdiv($n - $x, 2), intdiv($n - $y, 2), intdiv(imagesx($im) - $w, 2), intdiv(imagesy($im) - $h, 2), $x, $y, $w, $h);
            imagefilter($out, IMG_FILTER_BRIGHTNESS, (int) ($settings['brightness'] ?? 0));
            imagefilter($out, IMG_FILTER_CONTRAST, -(int) ($settings['contrast'] ?? 0));
            ob_start();
            try {
                imagewebp($out, null, 85);
                $result[$n] = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            abort_if(! $result[$n],500);
        }

        return $result;
    }
}
