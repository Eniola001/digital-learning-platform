<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/png" href="{{ asset('images/excellent-schools-round-logo.png') }}">
        <title>{{ $title ?? 'Admin LMS View' }}</title>
        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-gray-50 font-sans text-gray-950 antialiased">
        <div class="min-h-screen">
            <header class="border-b border-gray-200 bg-white">
                <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <span><img src="{{ asset('images/excellent-schools-round-logo.png') }}" alt="Excellent Schools logo" class="h-10 w-10"></span>
                        <div class = "flex flex-col">
                            <span class="block text-base font-semibold text-gray-950">{{ config('app.name', 'Digital Learning Platform') }}</span>
                            <span class="block text-sm text-gray-500">Learning Dashboard</span>
                        </div>
                    </a>

                    <div class="flex flex-wrap items-center justify-between gap-3 md:justify-end">
                        
                        <a href="/admin" class="rounded-md border border-emerald-700 px-3 py-2 text-sm font-medium text-emerald-800 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                            Admin Dashboard
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:border-gray-400 hover:text-gray-950 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                                Log out
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
                @isset($breadcrumbs)
                    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-gray-500" aria-label="Breadcrumb">
                        {{ $breadcrumbs }}
                    </nav>
                @endisset

                {{ $slot }}
            </main>
        </div>
    </body>
</html>



