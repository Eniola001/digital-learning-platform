<x-layouts.learner title="Dashboard">
    <div class="mb-8">
        <p class="text-sm font-medium uppercase text-emerald-700">Dashboard</p>
        <h1 class="mt-2 text-3xl font-semibold text-gray-950">Welcome, {{ auth()->user()->name }}</h1>
        <p class="mt-3 max-w-2xl text-base text-gray-600">Choose an academic session to browse the lessons available to your account.</p>
    </div>

    @if ($sessions->isEmpty())
        <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
            <h2 class="text-lg font-semibold text-gray-950">No lessons available yet</h2>
            <p class="mt-2 text-sm text-gray-600">Your account does not have any assigned lesson materials at the moment.</p>
        </section>
    @else
        <section class="mb-8 grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Academic sessions</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950">{{ $sessions->count() }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Available classes</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950">{{ $classes->count() }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Class-subjects</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950">{{ $assignedSubjectCount }}</p>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2">
            @foreach ($sessions as $academicSession)
                <a href="{{ route('sessions.show', $academicSession) }}" class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-700 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                    <span class="text-sm font-medium text-emerald-700">Academic session</span>
                    <span class="mt-2 block text-xl font-semibold text-gray-950">{{ $academicSession->name }}</span>
                    <span class="mt-3 block text-sm text-gray-600">{{ $academicSession->accessible_lessons_count }} {{ str('lesson')->plural($academicSession->accessible_lessons_count) }} available</span>
                </a>
            @endforeach
        </section>

        <section class="mt-10 grid gap-6 lg:grid-cols-2">
            <div>
                <h2 class="text-base font-semibold text-gray-950">Available classes</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($classes as $schoolClass)
                        <span class="rounded-md border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700">{{ $schoolClass->name }}</span>
                    @endforeach
                </div>
            </div>
            <div>
                <h2 class="text-base font-semibold text-gray-950">Available subjects</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($subjects as $subject)
                        <span class="rounded-md border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700">{{ $subject->name }}</span>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.learner>
