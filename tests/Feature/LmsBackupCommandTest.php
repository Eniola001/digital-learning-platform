<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LmsBackupCommandTest extends TestCase
{
    public function test_backup_command_creates_timestamped_private_backup_with_lesson_files_and_manifest(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/week-one.pdf', 'pdf-content');
        Storage::disk('local')->put('lessons/week-two.pptx', 'pptx-content');

        $this->artisan('lms:backup', [
            '--timestamp' => '2026-10-11_120000',
            '--skip-database' => true,
        ])->assertExitCode(0);

        Storage::disk('local')->assertExists('backups/2026-10-11_120000/lesson-files/week-one.pdf');
        Storage::disk('local')->assertExists('backups/2026-10-11_120000/lesson-files/week-two.pptx');
        Storage::disk('local')->assertExists('backups/2026-10-11_120000/manifest.json');

        $manifest = json_decode(Storage::disk('local')->get('backups/2026-10-11_120000/manifest.json'), true);

        $this->assertSame('backups/2026-10-11_120000', $manifest['backup_directory']);
        $this->assertSame(2, $manifest['lesson_files_copied']);
        $this->assertSame('skipped', $manifest['database']['status']);
    }

    public function test_backup_command_handles_missing_lesson_directory(): void
    {
        Storage::fake('local');

        $this->artisan('lms:backup', [
            '--timestamp' => '2026-10-11_121500',
            '--skip-database' => true,
        ])->assertExitCode(0);

        Storage::disk('local')->assertExists('backups/2026-10-11_121500/manifest.json');

        $manifest = json_decode(Storage::disk('local')->get('backups/2026-10-11_121500/manifest.json'), true);

        $this->assertSame(0, $manifest['lesson_files_copied']);
        $this->assertSame([], $manifest['lesson_files']);
    }

    public function test_invalid_backup_timestamp_fails_without_creating_manifest(): void
    {
        Storage::fake('local');

        $this->artisan('lms:backup', [
            '--timestamp' => 'bad-timestamp',
            '--skip-database' => true,
        ])->assertExitCode(1);

        Storage::disk('local')->assertMissing('backups/bad-timestamp/manifest.json');
    }

    public function test_backup_files_are_not_publicly_exposed(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/2026-10-11_120000/manifest.json', '{"secret":true}');

        $response = $this->get('/storage/backups/2026-10-11_120000/manifest.json');

        $this->assertContains($response->getStatusCode(), [403, 404]);
        $response->assertDontSee('secret', false);
    }
}
