<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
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
                    <div class="mb-4 flex size-11 items-center justify-center rounded-md bg-emerald-700 text-sm font-semibold text-white">DLP</div>
                    <h1 class="text-2xl font-semibold text-gray-950">Log in</h1>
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
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-950 shadow-xs outline-none transition placeholder:text-gray-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20">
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
