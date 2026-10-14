<x-layouts.admin-lms title="{{ $subject->name }} Lessons">
    <x-slot:breadcrumbs>
        <a href="{{ route('admin.lms') }}" class="hover:text-gray-900">Admin LMS</a>
        <span>/</span>
        <a href="{{ route('admin.lms.sessions.show', $academicSession) }}" class="hover:text-gray-900">{{ $academicSession->name }}</a>
        <span>/</span>
        <a href="{{ route('admin.lms.terms.show', [$academicSession, $term]) }}" class="hover:text-gray-900">{{ $term->name }}</a>
        <span>/</span>
        <span class="text-gray-900">{{ $schoolClass->name }} {{ $subject->name }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-8">
        <p class="text-sm font-medium uppercase text-emerald-700">{{ $academicSession->name }} / {{ $term->name }}</p>
        <h1 class="mt-2 text-3xl font-semibold text-gray-950">{{ $schoolClass->name }} - {{ $subject->name }}</h1>
        <p class="mt-3 max-w-2xl text-base text-gray-600">PDF files open in the browser when supported. Office documents download so you can open them on your device.</p>
    </div>

    <x-lms.lesson-groups :lesson-groups="$lessonGroups" />
</x-layouts.admin-lms>
