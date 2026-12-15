<?php

namespace App\Models;

use RuntimeException;

final class SystemStream
{
    private const MAGIC = "BKSYSTEM\x01";

    private string $state;

    public function __construct(private $stream, #[\SensitiveParameter] string $password, bool $writing)
    {
        self::check(is_resource($stream) && strlen($password) >= 24 && strlen($password) <= 256);
        if (! $writing) {
            self::check($this->read(strlen(self::MAGIC)) === self::MAGIC);
        }
        $salt = $writing ? random_bytes(16) : $this->read(16);
        $key = sodium_crypto_pwhash(32, $password, $salt, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        if ($writing) {
            [$this->state,$header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            $this->write(self::MAGIC.$salt.$header);
        } else {
            $this->state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($this->read(24), $key);
        }
        sodium_memzero($key);
    }

    public static function check(bool $ok): void
    {
        if (! $ok) {
            throw new RuntimeException('Sistem arşivi, ortam veya hedef doğrulanamadı.');
        }
    }

    private function read(int $n): string
    {
        $data = fread($this->stream, $n);
        self::check(is_string($data) && strlen($data) === $n);

        return $data;
    }

    private function write(string $data): void
    {
        self::check(fwrite($this->stream, $data) === strlen($data));
    }

    public function push(string $data, bool $final = false): void
    {
        self::check(strlen($data) <= 16777216);
        $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($this->state, $data, '', $final ? 3 : 0);
        $this->write(pack('N', strlen($cipher)).$cipher);
    }

    public function pull(bool $final = false): string
    {
        $size = unpack('N', $this->read(4))[1];
        self::check($size >= 17 && $size <= 16777233);
        $frame = sodium_crypto_secretstream_xchacha20poly1305_pull($this->state, $this->read($size));
        self::check($frame !== false && $frame[1] === ($final ? 3 : 0));
        if ($final) {
            self::check(fread($this->stream, 1) === '');
        }

        return $frame[0];
    }
}
