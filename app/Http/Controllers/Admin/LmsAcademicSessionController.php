<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use Illuminate\View\View;

class LmsAcademicSessionController extends Controller
{
    public function show(AcademicSession $academicSession): View
    {
        abort_unless($academicSession->lessons()->exists(), 404);

        $terms = $academicSession->terms()
            ->whereHas('lessons')
            ->withCount('lessons')
            ->orderBy('id')
            ->get();

        return view('admin.lms.sessions.show', [
            'academicSession' => $academicSession,
            'terms' => $terms,
        ]);
    }
}
