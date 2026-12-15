<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\UploadedFile;

final class Preflight extends Command
{
    protected $signature = 'bkstok:preflight {--release : Yayın ortamı ayarlarını da zorunlu tut}';

    protected $description = 'Veritabanına bağlanmadan PHP, derleme ve yayın yapılandırmasını denetler';

    public function handle(): int
    {
        $checks = ['PHP 8.3+ / 64 bit' => PHP_VERSION_ID >= 80300 && PHP_MAJOR_VERSION === 8 && PHP_INT_SIZE === 8];
        foreach (['pdo_mysql', 'pdo_sqlite', 'mbstring', 'intl', 'fileinfo', 'bcmath', 'sodium', 'zip', 'openssl', 'curl', 'dom', 'xmlreader', 'exif'] as $ext) {
            $checks["PHP $ext"] = extension_loaded($ext);
        }
        $checks['GD WebP'] = function_exists('imagewebp') && function_exists('imagecreatefromwebp');
        $checks['ZIP AES-256'] = extension_loaded('zip') && method_exists(\ZipArchive::class, 'isEncryptionMethodSupported') && \ZipArchive::isEncryptionMethodSupported(\ZipArchive::EM_AES_256);
        $checks['Derlenmiş arayüz'] = $this->assetsReady();
        $checks['Vite geliştirme sunucusu kapalı'] = ! file_exists(public_path('hot'));
        $checks['Manifest ve servis çalışanı'] = is_file(public_path('manifest.webmanifest')) && is_file(public_path('sw.js'));
        foreach (['storage/framework/views', 'storage/framework/cache/data', 'storage/logs', 'bootstrap/cache', 'storage/app/private'] as $dir) {
            $checks["Yazılabilir $dir"] = is_writable(base_path($dir));
        }
        if ($this->option('release')) {
            $scanner = config('services.clamscan');
            $checks['ClamAV çalıştırılabilir dosyası'] = is_string($scanner) && is_file($scanner) && is_executable($scanner);
            $checks['Yayın ortamı'] = app()->environment('production', 'staging');
            $checks['APP_DEBUG kapalı'] = config('app.debug') === false;
            $checks['APP_KEY şifreleme uyumu'] = $this->keyReady();
            $url = config('app.url');
            $checks['HTTPS uygulama adresi'] = is_string($url)
                && filter_var($url, FILTER_VALIDATE_URL) !== false
                && parse_url($url, PHP_URL_SCHEME) === 'https'
                && parse_url($url, PHP_URL_USER) === null
                && parse_url($url, PHP_URL_QUERY) === null
                && parse_url($url, PHP_URL_FRAGMENT) === null;
            $checks['Veritabanı oturumları'] = config('session.driver') === 'database';
            $checks['Güvenli oturum çerezi'] = config('session.secure') === true && config('session.http_only') === true && in_array(config('session.same_site'), ['lax', 'strict'], true);
            $checks['MariaDB veya MySQL bağlantı türü'] = in_array(config('database.default'), ['mysql', 'mariadb'], true);
            $checks['Özel dosya kökü'] = realpath(config('filesystems.disks.local.root')) === realpath(storage_path('app/private')) && is_dir(storage_path('app/private')) && ! is_link(storage_path('app/private'));
        }
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '[OK] ' : '[EKSİK] ').$label);
        }
        $this->line('CLI yükleme üst sınırı (bayt) '.UploadedFile::getMaxFilesize());
        $this->line('CLI bellek sınırı '.ini_get('memory_limit'));
        $this->line('Web PHP, TLS, veritabanı, cron, SMTP ve belge kökü ayrıca doğrulanmalıdır.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    private function keyReady(): bool
    {
        $key = config('app.key');
        $cipher = config('app.cipher');
        if (! is_string($key) || blank($key) || ! is_string($cipher)) {
            return false;
        }
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        return is_string($key) && Encrypter::supported($key, $cipher);
    }

    private function assetsReady(): bool
    {
        $file = public_path('build/manifest.json');
        if (! is_readable($file)) {
            return false;
        }
        $manifest = json_decode(file_get_contents($file), true);
        if (empty($manifest['resources/js/main.ts']['file'])) {
            return false;
        }
        foreach ($manifest as $entry) {
            if (! is_array($entry) || empty($entry['file'])) {
                return false;
            }
            foreach ([$entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? [])] as $asset) {
                if (! is_string($asset) || str_contains($asset, '..') || ! is_file(public_path('build/'.$asset))) {
                    return false;
                }
            }
        }

        return true;
    }
}
