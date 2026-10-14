<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function show(Request $request, AcademicSession $academicSession): View
    {
        $user = $request->user();

        abort_unless(
            $academicSession->lessons()->accessibleTo($user)->exists(),
            404,
        );

        $terms = $academicSession->terms()
            ->whereHas('lessons', fn ($query) => $query->accessibleTo($user))
            ->withCount([
                'lessons as accessible_lessons_count' => fn ($query) => $query->accessibleTo($user),
            ])
            ->orderBy('id')
            ->get();

        return view('sessions.show', [
            'academicSession' => $academicSession,
            'terms' => $terms,
        ]);
    }
}
