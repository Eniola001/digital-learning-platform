<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/png" href="{{ asset('images/excellent-schools-round-logo.png') }}">
        <title>Log in - {{ config('app.name', 'Digital Learning Platform') }}</title>
        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-gray-50 font-sans text-gray-950 antialiased">
        <main class="flex min-h-screen items-center justify-center px-4 py-10">
            <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <div class="mb-6">
                    <img src="{{ asset('images/excellent-schools-round-logo.png') }}" alt="Excellent Schools logo" class="mb-4 size-11 rounded-md object-contain">
                    <h1 class="text-2xl font-semibold text-gray-950">eLearning Platform − Log in</h1>
                    <p class="mt-2 text-sm text-gray-600">Use your school username and password to continue.</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="grid gap-5">
                    @csrf

                    <div class="grid gap-2">
                        <label for="username" class="text-sm font-medium text-gray-800">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-950 shadow-xs outline-none transition placeholder:text-gray-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20">
                        @error('username')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="password" class="text-sm font-medium text-gray-800">Password</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 pr-12 text-base text-gray-950 shadow-xs outline-none transition placeholder:text-gray-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20">
                            <button type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-gray-500 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-700">
                                <span data-eye><x-heroicon-o-eye class="size-5" /></span>
                                <span data-eye-off hidden><x-heroicon-o-eye-slash class="size-5" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                        Log in
                    </button>
                </form>
            </div>
        </main>
    </body>
</html>




