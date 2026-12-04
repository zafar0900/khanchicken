<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin') | Khan Chicken</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|inter:400,500,600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @stack('scripts')
</head>
<body class="min-h-screen bg-navy-50/60">
    @include('admin.partials.topbar')

    <main class="mx-auto max-w-7xl px-5 py-8 lg:px-8 lg:py-10">
        @if (session('success'))
            <div data-flash role="status" class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('error'))
            <div data-flash role="alert" class="mb-6 rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500">
                {{ $errors->first('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
