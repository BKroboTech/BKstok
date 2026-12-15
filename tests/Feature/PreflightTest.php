<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class PreflightTest extends TestCase
{
    public function test_release_validates_key_and_base_url_without_disclosing_credentials(): void
    {
        $raw = str_repeat('x', 32);
        $encoded = 'base64:'.base64_encode($raw);
        foreach ([
            [$raw, 'https://example.invalid/app', true],
            [$encoded, 'https://example.invalid', true],
            [$encoded.'!', 'https://example.invalid', false],
            ['short', 'https://example.invalid', false],
        ] as [$key, $url, $valid]) {
            config(['app.key' => $key, 'app.cipher' => 'AES-256-CBC', 'app.url' => $url]);
            Artisan::call('bkstok:preflight', ['--release' => true]);
            $output = Artisan::output();
            $this->assertStringContainsString(($valid ? '[OK]' : '[EKSİK]').' APP_KEY şifreleme uyumu', $output);
            $this->assertStringContainsString('[OK] HTTPS uygulama adresi', $output);
            $this->assertStringNotContainsString($key, $output);
        }
        foreach (['https://user:secret@example.invalid', 'https://example.invalid/?secret', 'https://example.invalid/#secret'] as $url) {
            config(['app.key' => $encoded, 'app.url' => $url]);
            Artisan::call('bkstok:preflight', ['--release' => true]);
            $output = Artisan::output();
            $this->assertStringContainsString('[EKSİK] HTTPS uygulama adresi', $output);
            $this->assertStringNotContainsString('secret', $output);
        }
    }

    public function test_release_check_rejects_unsafe_configuration_without_printing_secrets(): void
    {
        config(['app.key' => 'private-fixture-secret', 'app.debug' => true, 'app.url' => 'http://example.invalid', 'session.secure' => false]);
        $this->assertSame(1, Artisan::call('bkstok:preflight', ['--release' => true]));
        $output = Artisan::output();
        foreach (['APP_DEBUG kapalı', 'HTTPS uygulama adresi', 'Güvenli oturum çerezi'] as $label) {
            $this->assertStringContainsString('[EKSİK] '.$label, $output);
        }
        $this->assertStringNotContainsString('private-fixture-secret', $output);
        $this->assertStringNotContainsString('example.invalid', $output);
    }
}
