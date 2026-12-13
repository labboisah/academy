<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/kernelbridge-academy-logo.jpg') }}">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-paper text-brand-ink antialiased">
    <main class="grid min-h-screen place-items-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-brand-navy/10 sm:p-10">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
