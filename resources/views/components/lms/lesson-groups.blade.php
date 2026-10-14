@props(['lessonGroups'])

@if ($lessonGroups->isEmpty())
    <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
        <h2 class="text-lg font-semibold text-gray-950">No lessons available</h2>
        <p class="mt-2 text-sm text-gray-600">No lessons are available for this subject in the selected term yet.</p>
    </section>
@else
    <section class="grid gap-6">
        @foreach ($lessonGroups as $weekNumber => $lessons)
            <article class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h2 class="text-lg font-semibold text-gray-950">Week {{ $weekNumber }}</h2>
                </div>
                <div class="divide-y divide-gray-200">
                    @foreach ($lessons as $lesson)
                        <div class="grid gap-4 px-5 py-4 md:grid-cols-[1fr_auto] md:items-center">
                            <div>
                                <h3 class="text-base font-semibold text-gray-950">Lesson {{ $lesson->lesson_number }} - {{ $lesson->title }}</h3>
                                @if ($lesson->description)
                                    <p class="mt-1 text-sm text-gray-600">{{ $lesson->description }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-medium text-gray-600">
                                    <span class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 uppercase text-gray-700">{{ $lesson->displayFileType() }}</span>
                                    @if ($lesson->displayFileSize())
                                        <span>{{ $lesson->displayFileSize() }}</span>
                                    @endif
                                    @unless ($lesson->isPdf())
                                        <span class="text-gray-500">Download to open this file on your device.</span>
                                    @endunless
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                @if ($lesson->isPdf())
                                    <a href="{{ route('lessons.view', $lesson) }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-emerald-700 px-3 py-2 text-sm font-medium text-emerald-800 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">View</a>
                                @endif
                                <a href="{{ route('lessons.download', $lesson) }}" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-medium text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">Download</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>
@endif
