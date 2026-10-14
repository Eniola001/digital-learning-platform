<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\View\View;

class LmsDashboardController extends Controller
{
    public function __invoke(): View
    {
        $sessions = AcademicSession::query()
            ->whereHas('lessons')
            ->withCount('lessons')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::query()
            ->whereHas('lessons')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->whereHas('lessons')
            ->orderBy('name')
            ->get();

        $totalLessons = Lesson::query()->count();

        return view('admin.lms.dashboard', [
            'sessions' => $sessions,
            'classes' => $classes,
            'subjects' => $subjects,
            'totalLessons' => $totalLessons,
        ]);
    }
}
