<?php

namespace App\Models;

use App\Services\LessonIntegrity;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'description',
    'academic_session_id',
    'term_id',
    'school_class_id',
    'subject_id',
    'week_number',
    'lesson_number',
    'file_path',
    'original_filename',
    'file_type',
    'file_size',
    'uploaded_by',
])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    private const MIME_TYPE_LABELS = [
        'application/pdf' => 'PDF',
        'application/msword' => 'Word Document',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'Word Document',
        'application/vnd.ms-powerpoint' => 'PowerPoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'PowerPoint',
        'application/vnd.ms-excel' => 'Spreadsheet',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'Spreadsheet',
    ];

    /**
     * @var array<string, string>
     */
    private const EXTENSION_LABELS = [
        'pdf' => 'PDF',
        'doc' => 'Word Document',
        'docx' => 'Word Document',
        'ppt' => 'PowerPoint',
        'pptx' => 'PowerPoint',
        'xls' => 'Spreadsheet',
        'xlsx' => 'Spreadsheet',
    ];

    /**
     * @return BelongsTo<AcademicSession, $this>
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function displayFileType(): string
    {
        $mimeType = Str::lower((string) $this->file_type);

        if (isset(self::MIME_TYPE_LABELS[$mimeType])) {
            return self::MIME_TYPE_LABELS[$mimeType];
        }

        $extension = Str::lower(pathinfo((string) $this->original_filename, PATHINFO_EXTENSION));

        return self::EXTENSION_LABELS[$extension] ?? 'Document';
    }

    public function isPdf(): bool
    {
        return $this->displayFileType() === 'PDF';
    }

    public function isOfficeDocument(): bool
    {
        return in_array($this->displayFileType(), ['PowerPoint', 'Word Document', 'Spreadsheet'], true);
    }

    public function displayFileSize(): ?string
    {
        if (! is_numeric($this->file_size) || (int) $this->file_size <= 0) {
            return null;
        }

        $bytes = (int) $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;

        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }

        return round($bytes, $unitIndex === 0 ? 0 : 1).' '.$units[$unitIndex];
    }

    #[Scope]
    protected function accessibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereExists(function ($subQuery) use ($user): void {
            $subQuery->selectRaw('1')
                ->from('user_class_subjects')
                ->where('user_class_subjects.user_id', $user->getKey())
                ->whereColumn('user_class_subjects.school_class_id', 'lessons.school_class_id')
                ->whereColumn('user_class_subjects.subject_id', 'lessons.subject_id');
        });
    }

    protected static function booted(): void
    {
        static::saving(function (Lesson $lesson): void {
            LessonIntegrity::assertValid($lesson);
        });
    }
}
