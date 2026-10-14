<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('lms:backup {--timestamp= : Override the backup timestamp for testing or scheduled runs} {--skip-database : Do not attempt a configured database dump}')]
#[Description('Create a private local LMS backup of lesson files and restore metadata.')]
class LmsBackupCommand extends Command
{
    public function handle(): int
    {
        $diskName = (string) config('lms.backup.disk', 'local');
        $backupRoot = $this->normalizedRelativePath((string) config('lms.backup.path', 'backups'));
        $timestamp = $this->option('timestamp') ?: Carbon::now()->format('Y-m-d_His');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}_\d{6}$/', (string) $timestamp)) {
            $this->error('The backup timestamp must use the format YYYY-MM-DD_HHMMSS.');

            return self::FAILURE;
        }

        $backupDirectory = $backupRoot.'/'.$timestamp;
        $lessonBackupDirectory = $backupDirectory.'/lesson-files';
        $disk = Storage::disk($diskName);
        $lessonFiles = Storage::disk('local')->allFiles('lessons');
        $copiedFiles = [];

        foreach ($lessonFiles as $lessonFile) {
            $lessonFile = str_replace('\\', '/', $lessonFile);
            $destination = $lessonBackupDirectory.'/'.Str::after($lessonFile, 'lessons/');
            $disk->put($destination, Storage::disk('local')->get($lessonFile));
            $copiedFiles[] = $destination;
        }

        $database = $this->dumpDatabase($diskName, $backupDirectory);
        $manifest = [
            'created_at' => Carbon::now()->toIso8601String(),
            'application' => config('app.name'),
            'environment' => app()->environment(),
            'backup_disk' => $diskName,
            'backup_directory' => $backupDirectory,
            'lesson_source_disk' => 'local',
            'lesson_source_directory' => 'lessons',
            'lesson_files_copied' => count($copiedFiles),
            'lesson_files' => $copiedFiles,
            'database' => $database,
            'restore_notes' => [
                'Restore the database dump manually before copying lesson files back into the private local disk.',
                'Lesson files belong under storage/app/private/lessons when using the default local disk.',
            ],
        ];

        $disk->put($backupDirectory.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info("Backup created at {$backupDirectory} on the {$diskName} disk.");
        $this->line("Lesson files copied: {$manifest['lesson_files_copied']}");
        $this->line('Database dump: '.$database['status']);

        return self::SUCCESS;
    }

    /**
     * @return array{status: string, path?: string, reason?: string}
     */
    private function dumpDatabase(string $diskName, string $backupDirectory): array
    {
        if ($this->option('skip-database')) {
            return [
                'status' => 'skipped',
                'reason' => 'Database dump was skipped by command option.',
            ];
        }

        $connection = (string) Config::get('database.default');
        $driver = (string) Config::get("database.connections.{$connection}.driver");
        $mysqldumpPath = config('lms.backup.mysqldump_path');

        if ($driver !== 'mysql') {
            return [
                'status' => 'manual_required',
                'reason' => "Automatic database dump supports mysql only; current driver is {$driver}.",
            ];
        }

        if (blank($mysqldumpPath)) {
            return [
                'status' => 'manual_required',
                'reason' => 'Set LMS_BACKUP_MYSQLDUMP_PATH to enable automatic MySQL dumps on this machine.',
            ];
        }

        $dumpPath = $backupDirectory.'/database.sql';
        $tempPath = storage_path('app/private/'.$backupDirectory.'/database.sql.tmp');
        $database = (string) Config::get("database.connections.{$connection}.database");
        $username = (string) Config::get("database.connections.{$connection}.username");
        $password = (string) Config::get("database.connections.{$connection}.password");
        $host = (string) Config::get("database.connections.{$connection}.host", '127.0.0.1');
        $port = (string) Config::get("database.connections.{$connection}.port", '3306');

        Storage::disk($diskName)->makeDirectory($backupDirectory);
        File::ensureDirectoryExists(dirname($tempPath));

        $result = Process::env(['MYSQL_PWD' => $password])->run([
            (string) $mysqldumpPath,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--routines',
            '--result-file='.$tempPath,
            $database,
        ]);

        if ($result->failed()) {
            return [
                'status' => 'failed',
                'reason' => 'mysqldump failed. Check the configured executable path and database credentials.',
            ];
        }

        Storage::disk($diskName)->put($dumpPath, file_get_contents($tempPath) ?: '');
        @unlink($tempPath);

        return [
            'status' => 'created',
            'path' => $dumpPath,
        ];
    }

    private function normalizedRelativePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            return 'backups';
        }

        return $path;
    }
}
