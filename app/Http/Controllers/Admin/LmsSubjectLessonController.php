<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\View\View;

class LmsSubjectLessonController extends Controller
{
    public function show(
        AcademicSession $academicSession,
        Term $term,
        SchoolClass $schoolClass,
        Subject $subject,
    ): View {
        abort_unless($term->academic_session_id === $academicSession->id, 404);
        abort_unless($schoolClass->subjects()->whereKey($subject->id)->exists(), 404);

        $lessons = Lesson::query()
            ->where('academic_session_id', $academicSession->id)
            ->where('term_id', $term->id)
            ->where('school_class_id', $schoolClass->id)
            ->where('subject_id', $subject->id)
            ->orderBy('week_number')
            ->orderBy('lesson_number')
            ->get();

        return view('admin.lms.subjects.lessons', [
            'academicSession' => $academicSession,
            'term' => $term,
            'schoolClass' => $schoolClass,
            'subject' => $subject,
            'lessonGroups' => $lessons->groupBy('week_number'),
        ]);
    }
}
