<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $sessions = AcademicSession::query()
            ->whereHas('lessons', fn ($query) => $query->accessibleTo($user))
            ->withCount([
                'lessons as accessible_lessons_count' => fn ($query) => $query->accessibleTo($user),
            ])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::query()
            ->whereHas('lessons', fn ($query) => $query->accessibleTo($user))
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->whereHas('lessons', fn ($query) => $query->accessibleTo($user))
            ->orderBy('name')
            ->get();

        $assignedSubjectCount = Lesson::query()
            ->accessibleTo($user)
            ->select('school_class_id', 'subject_id')
            ->distinct()
            ->count();

        return view('dashboard', [
            'sessions' => $sessions,
            'classes' => $classes,
            'subjects' => $subjects,
            'assignedSubjectCount' => $assignedSubjectCount,
        ]);
    }
}
