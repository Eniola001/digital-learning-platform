<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminDeletionGuard
{
    public static function academicSessionBlockReason(AcademicSession $session): ?string
    {
        if ($session->terms()->exists()) {
            return 'This academic session has terms and cannot be deleted.';
        }

        if ($session->lessons()->exists()) {
            return 'This academic session has lessons and cannot be deleted.';
        }

        return null;
    }

    public static function termBlockReason(Term $term): ?string
    {
        if ($term->lessons()->exists()) {
            return 'This term has lessons and cannot be deleted.';
        }

        return null;
    }

    public static function schoolClassBlockReason(SchoolClass $schoolClass): ?string
    {
        if ($schoolClass->lessons()->exists()) {
            return 'This class has lessons and cannot be deleted.';
        }

        if ($schoolClass->subjects()->exists()) {
            return 'This class still has assigned subjects.';
        }

        if ($schoolClass->assignedUsers()->exists()) {
            return 'This class still has user assignments.';
        }

        return null;
    }

    public static function subjectBlockReason(Subject $subject): ?string
    {
        if ($subject->lessons()->exists()) {
            return 'This subject has lessons and cannot be deleted.';
        }

        if ($subject->schoolClasses()->exists()) {
            return 'This subject is still assigned to classes.';
        }

        if ($subject->assignedUsers()->exists()) {
            return 'This subject still has user assignments.';
        }

        return null;
    }

    public static function userBlockReason(User $user): ?string
    {
        if ($user->uploadedLessons()->exists()) {
            return 'This user uploaded lessons and cannot be deleted. Deactivate the account instead.';
        }

        return null;
    }

    /**
     * @param  array<int, int|string>  $subjectIds
     *
     * @throws ValidationException
     */
    public static function syncClassSubjects(SchoolClass $schoolClass, array $subjectIds): void
    {
        $subjectIds = collect($subjectIds)->filter()->map(fn (int|string $id): int => (int) $id)->unique()->values();
        $currentIds = $schoolClass->subjects()->pluck('subjects.id');
        $removedIds = $currentIds->diff($subjectIds);

        foreach ($removedIds as $subjectId) {
            if (DB::table('lessons')
                ->where('school_class_id', $schoolClass->id)
                ->where('subject_id', $subjectId)
                ->exists()) {
                throw ValidationException::withMessages([
                    'subject_ids' => 'You cannot remove a subject from this class while lessons still use that class-subject pair.',
                ]);
            }

            if (DB::table('user_class_subjects')
                ->where('school_class_id', $schoolClass->id)
                ->where('subject_id', $subjectId)
                ->exists()) {
                throw ValidationException::withMessages([
                    'subject_ids' => 'You cannot remove a subject from this class while user assignments still use that class-subject pair.',
                ]);
            }
        }

        $schoolClass->subjects()->sync($subjectIds->all());
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     *
     * @throws ValidationException
     */
    public static function syncUserAssignments(User $user, array $assignments): void
    {
        if (! $user->isSubUser()) {
            return;
        }

        $rows = collect($assignments)
            ->map(fn (array $assignment): array => [
                'school_class_id' => isset($assignment['school_class_id']) ? (int) $assignment['school_class_id'] : null,
                'subject_id' => isset($assignment['subject_id']) ? (int) $assignment['subject_id'] : null,
            ])
            ->filter(fn (array $assignment): bool => filled($assignment['school_class_id']) && filled($assignment['subject_id']))
            ->values();

        if ($rows->duplicates(fn (array $assignment): string => $assignment['school_class_id'].'-'.$assignment['subject_id'])->isNotEmpty()) {
            throw ValidationException::withMessages([
                'assignments' => 'Duplicate class-subject assignments are not allowed.',
            ]);
        }

        foreach ($rows as $assignment) {
            if (! DB::table('class_subjects')
                ->where('school_class_id', $assignment['school_class_id'])
                ->where('subject_id', $assignment['subject_id'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'assignments' => 'Each assignment subject must be offered by the selected class.',
                ]);
            }
        }

        DB::transaction(function () use ($user, $rows): void {
            DB::table('user_class_subjects')->where('user_id', $user->id)->delete();

            foreach ($rows as $assignment) {
                DB::table('user_class_subjects')->insert([
                    'user_id' => $user->id,
                    'school_class_id' => $assignment['school_class_id'],
                    'subject_id' => $assignment['subject_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
