<?php

namespace Tests\Feature;

use App\Models\UpdateBackups;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UpdateBackupsTest extends TestCase
{
    public function test_latest_five_are_checked_without_removing_older_archives(): void
    {
        $disk = Storage::fake('local');
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $id = (string) Str::uuid();
            $ids[] = $id;
            $disk->put("system/$id.bksafe", "fixture-$i");
            $this->assertSame(array_slice(array_reverse($ids), 0, 5), UpdateBackups::record($id));
        }
        $disk->assertExists("system/{$ids[0]}.bksafe");
        $disk->put("system/{$ids[0]}.bksafe", 'outside-window');
        $this->assertCount(5, UpdateBackups::verifyLatest());
        $disk->put("system/{$ids[1]}.bksafe", 'fixture-X');
        $this->expectException(\RuntimeException::class);
        UpdateBackups::verifyLatest();
    }

    public function test_missing_archive_cannot_be_registered(): void
    {
        Storage::fake('local');
        $this->expectException(\RuntimeException::class);
        UpdateBackups::record((string) Str::uuid());
    }

    public function test_restore_rejects_update_option(): void
    {
        $this->artisan('bkstok:system restore --pre-update')
            ->expectsOutput('--pre-update yalnız backup ile kullanılabilir.')
            ->assertExitCode(1);
    }
}
