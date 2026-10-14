<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonIntegrity
{
    /**
     * @return array<string, string>
     */
    public static function errorsFor(Lesson $lesson): array
    {
        $errors = [];

        if (! Term::query()
            ->whereKey($lesson->term_id)
            ->where('academic_session_id', $lesson->academic_session_id)
            ->exists()) {
            $errors['term_id'] = 'The selected term must belong to the selected academic session.';
        }

        if (! DB::table('class_subjects')
            ->where('school_class_id', $lesson->school_class_id)
            ->where('subject_id', $lesson->subject_id)
            ->exists()) {
            $errors['subject_id'] = 'The selected subject must be offered by the selected class.';
        }

        return $errors;
    }

    /**
     * @throws ValidationException
     */
    public static function assertValid(Lesson $lesson): void
    {
        $errors = self::errorsFor($lesson);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
