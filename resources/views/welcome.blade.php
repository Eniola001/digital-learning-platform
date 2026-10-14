<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Excellent Schools digital learning platform. A place for lessons, discovery, and learning beyond the classroom.">
        <title>Excellent Schools | Digital Learning</title>
        <link rel="icon" type="image/png" href="{{ asset('images/excellent-schools-round-logo.png') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-gray-950 antialiased">
        @php
            $learningUrl = auth()->check()
                ? (auth()->user()->isAdmin() ? url('/admin') : route('dashboard'))
                : route('login');
        @endphp
        <header class="border-b border-gray-200">
            <nav aria-label="Main navigation" class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-3">
                    <img src="{{ asset('images/excellent-schools-round-logo.png') }}" alt="Excellent Schools" width="48" height="48" class="size-12 shrink-0 object-contain">
                    <span class="text-sm font-semibold sm:text-base">Excellent Schools<span class="block text-xs font-normal text-gray-500">Digital Learning</span></span>
                </a>
                <a href="{{ $learningUrl }}" class="inline-flex shrink-0 items-center gap-2 rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                    {{ auth()->check() ? 'My dashboard' : 'Log in' }}
                    <x-heroicon-o-arrow-right class="size-4" />
                </a>
            </nav>
        </header>
        <main>
            <section class="relative isolate flex min-h-[480px] items-center overflow-hidden bg-gray-900 sm:min-h-[560px]">
                <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&amp;fit=crop&amp;w=2000&amp;q=85" alt="Students learning together in a classroom" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full object-cover">
                <div class="absolute inset-0 -z-10 bg-black/60"></div>
                <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                    <p class="mb-5 text-sm font-medium uppercase text-emerald-200">A brighter future starts here</p>
                    <h1 class="max-w-2xl text-4xl leading-tight font-semibold text-white sm:text-5xl">Excellent Schools<br>Digital Learning</h1>
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-gray-100">Keep your curiosity growing. Connect with your lessons and make every day an opportunity to learn.</p>
                    <a href="{{ $learningUrl }}" class="mt-8 inline-flex items-center gap-3 rounded-md bg-white px-5 py-3 text-sm font-semibold text-emerald-900 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                        Continue learning <x-heroicon-o-arrow-right class="size-5" />
                    </a>
                </div>
            </section>
            <!-- <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 border-b border-gray-200 pb-10 md:grid-cols-2 md:items-center">
                    <h2 class="text-2xl font-semibold">Learning beyond the classroom.</h2>
                    <p class="max-w-xl leading-relaxed text-gray-600">Build understanding, explore new ideas, and return to the subjects that inspire you. Your next lesson is a step toward something bigger.</p>
                </div>
                <div class="mt-10 grid gap-8 sm:grid-cols-3">
                    <div>
                        <x-heroicon-o-book-open class="mb-4 size-7 text-emerald-700" />
                        <h3 class="text-base font-semibold">Discover</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Find fresh ideas in every subject.</p>
                    </div>
                    <div>
                        <x-heroicon-o-light-bulb class="mb-4 size-7 text-amber-600" />
                        <h3 class="text-base font-semibold">Understand</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Take time to make each concept your own.</p>
                    </div>
                    <div>
                        <x-heroicon-o-academic-cap class="mb-4 size-7 text-rose-600" />
                        <h3 class="text-base font-semibold">Grow</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Bring more confidence to your learning.</p>
                    </div>
                </div>
            </section> -->
        </main>
        <!-- <footer class="border-t border-gray-200 bg-gray-50">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-6 text-xs text-gray-500 sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} Excellent Schools</p>
                <p>Digital Learning Platform</p>
            </div>
        </footer> -->
    </body>
</html>
