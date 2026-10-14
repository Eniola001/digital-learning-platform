<?php

namespace App\Services;

use App\Models\Lesson;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonFileManager
{
    public const MAX_UPLOAD_SIZE_KB = 51200;

    public const ACCEPTED_FILE_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    private const LESSON_DIRECTORY = 'lessons/';

    public static function applyMetadata(array $data): array
    {
        if (blank($data['file_path'] ?? null)) {
            return $data;
        }

        $disk = Storage::disk('local');

        $data['file_type'] = $disk->mimeType($data['file_path']) ?: ($data['file_type'] ?? null);
        $data['file_size'] = $disk->exists($data['file_path']) ? $disk->size($data['file_path']) : ($data['file_size'] ?? null);

        return $data;
    }

    public static function inlineResponse(Lesson $lesson): StreamedResponse
    {
        if (! $lesson->isPdf()) {
            return self::downloadResponse($lesson);
        }

        return self::disk()->response(
            self::validatedPathOrFail($lesson),
            self::safeOriginalFilename($lesson),
            self::responseHeaders($lesson),
            'inline',
        );
    }

    public static function downloadResponse(Lesson $lesson): StreamedResponse
    {
        return self::disk()->download(
            self::validatedPathOrFail($lesson),
            self::safeOriginalFilename($lesson),
            self::responseHeaders($lesson),
        );
    }

    public static function deleteFile(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $disk = Storage::disk('local');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    public static function deleteLessonFile(Lesson $lesson): void
    {
        self::deleteFile($lesson->file_path);
    }

    private static function validatedPathOrFail(Lesson $lesson): string
    {
        $path = $lesson->file_path;

        if (! is_string($path) || ! self::isValidLessonPath($path)) {
            Log::warning('Invalid lesson file path metadata.', [
                'lesson_id' => $lesson->getKey(),
            ]);

            abort(404);
        }

        if (! self::disk()->exists($path)) {
            Log::warning('Lesson file is missing from private storage.', [
                'lesson_id' => $lesson->getKey(),
            ]);

            abort(404);
        }

        return $path;
    }

    private static function isValidLessonPath(string $path): bool
    {
        return Str::startsWith($path, self::LESSON_DIRECTORY)
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && ! Str::startsWith($path, ['/'])
            && ! preg_match('/^[A-Za-z]:/', $path);
    }

    /**
     * @return array<string, string>
     */
    private static function responseHeaders(Lesson $lesson): array
    {
        $fileType = is_string($lesson->file_type) && $lesson->file_type !== ''
            ? $lesson->file_type
            : (self::disk()->mimeType($lesson->file_path) ?: 'application/octet-stream');

        return [
            'Content-Type' => $fileType,
        ];
    }

    private static function safeOriginalFilename(Lesson $lesson): string
    {
        $filename = is_string($lesson->original_filename) ? $lesson->original_filename : '';
        $filename = str_replace(['/', '\\'], '', $filename);
        $filename = preg_replace('/[\x00-\x1F\x7F]+/', '', $filename) ?: '';
        $filename = trim($filename);

        return $filename !== '' ? $filename : "lesson-{$lesson->getKey()}";
    }

    private static function disk(): FilesystemAdapter
    {
        return Storage::disk('local');
    }
}
