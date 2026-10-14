<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Services\LessonFileManager;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonFileController extends Controller
{
    public function view(Lesson $lesson): StreamedResponse
    {
        Gate::authorize('view', $lesson);

        return LessonFileManager::inlineResponse($lesson);
    }

    public function download(Lesson $lesson): StreamedResponse
    {
        Gate::authorize('download', $lesson);

        return LessonFileManager::downloadResponse($lesson);
    }
}
