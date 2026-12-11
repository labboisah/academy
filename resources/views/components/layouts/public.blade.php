<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="font-semibold text-indigo-700">{{ config('academy.name') }}</a>
            <a href="{{ route('programmes.index') }}" class="text-sm font-medium hover:text-indigo-700">Programmes</a>
        </nav>
    </header>
    <main>{{ $slot }}</main>
    <footer class="mt-12 border-t border-slate-200 py-6 text-center text-sm text-slate-500">
        {{ config('academy.name') }}
    </footer>
</body>
</html>
