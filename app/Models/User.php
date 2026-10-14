<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'username', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUB_USER = 'sub_user';

    /**
     * @return HasMany<Lesson, $this>
     */
    public function uploadedLessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'uploaded_by');
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function assignedSchoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'user_class_subjects')
            ->withPivot('subject_id')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Subject, $this>
     */
    public function assignedSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'user_class_subjects')
            ->withPivot('school_class_id')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSubUser(): bool
    {
        return $this->role === self::ROLE_SUB_USER;
    }

    public function canAuthenticate(): bool
    {
        return $this->is_active;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->canAuthenticate() && $this->isAdmin();
    }

    public function canAccessClassSubject(SchoolClass|int $schoolClass, Subject|int $subject): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $schoolClassId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;
        $subjectId = $subject instanceof Subject ? $subject->getKey() : $subject;

        return $this->assignedSubjects()
            ->wherePivot('school_class_id', $schoolClassId)
            ->wherePivot('subject_id', $subjectId)
            ->exists();
    }

    public function canViewSubject(SchoolClass|int $schoolClass, Subject|int $subject): bool
    {
        return $this->canAccessClassSubject($schoolClass, $subject);
    }

    public function canViewLesson(Lesson $lesson): bool
    {
        return $this->canAccessClassSubject($lesson->school_class_id, $lesson->subject_id);
    }

    public function canDownloadLesson(Lesson $lesson): bool
    {
        return $this->canViewLesson($lesson);
    }

    #[Scope]
    protected function activeSubUsers(Builder $query): Builder
    {
        return $query
            ->where('role', self::ROLE_SUB_USER)
            ->where('is_active', true);
    }

    #[Scope]
    protected function withDashboardLessonAccessCounts(Builder $query): Builder
    {
        return $query->addSelect([
            'assigned_classes_count' => DB::table('user_class_subjects')
                ->selectRaw('COUNT(DISTINCT user_class_subjects.school_class_id)')
                ->whereColumn('user_class_subjects.user_id', 'users.id'),
            'accessible_lessons_count' => DB::table('lessons')
                ->selectRaw('COUNT(DISTINCT lessons.id)')
                ->join('user_class_subjects', function ($join): void {
                    $join->on('user_class_subjects.school_class_id', '=', 'lessons.school_class_id')
                        ->on('user_class_subjects.subject_id', '=', 'lessons.subject_id')
                        ->whereColumn('user_class_subjects.user_id', 'users.id');
                }),
        ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
