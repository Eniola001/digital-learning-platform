<x-layouts.admin-lms title="{{ $academicSession->name }}">
    <x-slot:breadcrumbs>
        <a href="{{ route('admin.lms') }}" class="hover:text-gray-900">Admin LMS</a>
        <span>/</span>
        <span class="text-gray-900">{{ $academicSession->name }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-8">
        <p class="text-sm font-medium uppercase text-emerald-700">Academic session</p>
        <h1 class="mt-2 text-3xl font-semibold text-gray-950">{{ $academicSession->name }}</h1>
        <p class="mt-3 max-w-2xl text-base text-gray-600">Choose a term to continue browsing all classes and subjects with lessons.</p>
    </div>

    @if ($terms->isEmpty())
        <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
            <h2 class="text-lg font-semibold text-gray-950">No terms available</h2>
            <p class="mt-2 text-sm text-gray-600">No lessons are available for this session yet.</p>
        </section>
    @else
        <section class="grid gap-4 md:grid-cols-2">
            @foreach ($terms as $term)
                <a href="{{ route('admin.lms.terms.show', [$academicSession, $term]) }}" class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition hover:border-emerald-700 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                    <span class="text-sm font-medium text-emerald-700">Term</span>
                    <span class="mt-2 block text-xl font-semibold text-gray-950">{{ $term->name }}</span>
                    <span class="mt-3 block text-sm text-gray-600">{{ $term->lessons_count }} {{ str('lesson')->plural($term->lessons_count) }} available</span>
                </a>
            @endforeach
        </section>
    @endif
</x-layouts.admin-lms>
