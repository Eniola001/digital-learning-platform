<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TermClassSubjectController extends Controller
{
    public function show(Request $request, AcademicSession $academicSession, Term $term): View
    {
        $user = $request->user();

        abort_unless($term->academic_session_id === $academicSession->id, 404);
        abort_unless(
            $term->lessons()
                ->where('academic_session_id', $academicSession->id)
                ->accessibleTo($user)
                ->exists(),
            404,
        );

        $classSubjectLessons = Lesson::query()
            ->accessibleTo($user)
            ->where('academic_session_id', $academicSession->id)
            ->where('term_id', $term->id)
            ->select('school_class_id', 'subject_id')
            ->distinct()
            ->with(['schoolClass', 'subject'])
            ->orderBy('school_class_id')
            ->orderBy('subject_id')
            ->get();

        $classSubjectGroups = $classSubjectLessons
            ->groupBy('school_class_id')
            ->map(fn ($lessons) => [
                'schoolClass' => $lessons->first()->schoolClass,
                'subjects' => $lessons->sortBy(fn ($lesson) => $lesson->subject->name)->values(),
            ])
            ->sortBy(fn ($group) => $group['schoolClass']->name)
            ->values();

        return view('terms.show', [
            'academicSession' => $academicSession,
            'term' => $term,
            'classSubjectGroups' => $classSubjectGroups,
        ]);
    }
}
