<x-layouts.admin-lms title="{{ $term->name }}">
    <x-slot:breadcrumbs>
        <a href="{{ route('admin.lms') }}" class="hover:text-gray-900">Admin LMS</a>
        <span>/</span>
        <a href="{{ route('admin.lms.sessions.show', $academicSession) }}" class="hover:text-gray-900">{{ $academicSession->name }}</a>
        <span>/</span>
        <span class="text-gray-900">{{ $term->name }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-8">
        <p class="text-sm font-medium uppercase text-emerald-700">{{ $academicSession->name }}</p>
        <h1 class="mt-2 text-3xl font-semibold text-gray-950">{{ $term->name }}</h1>
        <p class="mt-3 max-w-2xl text-base text-gray-600">Select a class and subject to browse all matching lessons.</p>
    </div>

    @if ($classSubjectGroups->isEmpty())
        <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
            <h2 class="text-lg font-semibold text-gray-950">No subjects available</h2>
            <p class="mt-2 text-sm text-gray-600">No lessons are available for this term yet.</p>
        </section>
    @else
        <section class="grid gap-5">
            @foreach ($classSubjectGroups as $group)
                <article class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-xl font-semibold text-gray-950">{{ $group['schoolClass']->name }}</h2>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($group['subjects'] as $lesson)
                            <a href="{{ route('admin.lms.subjects.lessons', [$academicSession, $term, $group['schoolClass'], $lesson->subject]) }}" class="rounded-md border border-gray-200 p-4 transition hover:border-emerald-700 hover:bg-emerald-50/60 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                                <span class="block text-base font-semibold text-gray-950">{{ $lesson->subject->name }}</span>
                                <span class="mt-1 block text-sm text-gray-600">View lessons</span>
                            </a>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</x-layouts.admin-lms>
