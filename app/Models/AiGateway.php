<?php

namespace App\Models;

// Retired transport. Older jobs must never contact a provider.
final class AiGateway
{
    public static function run(object $profile, string $text, ?string $photo): array
    {
        abort(403);
    }
}
