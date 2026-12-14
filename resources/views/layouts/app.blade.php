<!DOCTYPE html>
<html lang="{{ (string) str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ is_string($__env->yieldContent('title')) ? $__env->yieldContent('title') : 'MaluMate' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sinhala text-slate-900">
    @auth
        <aside class="fixed inset-y-0 left-0 hidden w-64 bg-primary-dark text-white md:flex md:flex-col">
            <a href="{{ auth()->user()->isOwner() ? route('owner.dashboard') : route('worker.dashboard') }}" class="flex items-center gap-3 px-6 py-5">
                <img src="{{ asset('images/logo.png') }}" alt="මාළුMate" class="h-12 w-12 rounded-xl object-contain">
                <span class="text-xl font-bold">මාළුMate</span>
            </a>
            <nav class="flex-1 space-y-1 px-3 py-4">
                @if(auth()->user()->isOwner())
                    <a href="{{ route('owner.dashboard') }}" class="block rounded-lg px-4 py-3 text-sm hover:bg-primary-blue">{{ (string) __('dashboard.layout_dashboard') }}</a>
                    <a href="{{ route('owner.boats.index') }}" class="block rounded-lg px-4 py-3 text-sm hover:bg-primary-blue">{{ (string) __('dashboard.layout_boats') }}</a>
                    <a href="{{ route('owner.crew.index') }}" class="block rounded-lg px-4 py-3 text-sm hover:bg-primary-blue">{{ (string) __('dashboard.layout_crew') }}</a>
                    <a href="{{ route('owner.trips.index') }}" class="block rounded-lg px-4 py-3 text-sm hover:bg-primary-blue">{{ (string) __('dashboard.layout_trips') }}</a>
                @else
                    <a href="{{ route('worker.dashboard') }}" class="block rounded-lg px-4 py-3 text-sm hover:bg-primary-blue">{{ (string) __('dashboard.layout_dashboard') }}</a>
                @endif
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="px-3 pb-5">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-white/20 px-4 py-3 text-left text-sm hover:bg-white/10">{{ (string) __('dashboard.layout_logout') }}</button>
            </form>
        </aside>
        <main class="pb-20 md:ml-64 md:pb-0">
            <header class="border-b border-slate-200 bg-white px-4 py-4 md:px-8">
                <h1 class="text-lg font-semibold text-primary-dark">{{ is_string($__env->yieldContent('title')) ? $__env->yieldContent('title') : 'MaluMate' }}</h1>
            </header>
            <div class="p-4 md:p-8">@yield('content')</div>
        </main>
        <nav class="fixed inset-x-0 bottom-0 z-20 flex border-t border-slate-200 bg-white md:hidden" aria-label="{{ (string) __('dashboard.layout_main_navigation') }}">
            <a href="{{ auth()->user()->isOwner() ? route('owner.dashboard') : route('worker.dashboard') }}" class="flex-1 py-3 text-center text-sm text-primary-dark">{{ (string) __('dashboard.layout_dashboard') }}</a>
            @if(auth()->user()->isOwner())
                <a href="{{ route('owner.boats.index') }}" class="flex-1 py-3 text-center text-sm text-primary-dark">{{ (string) __('dashboard.layout_boats') }}</a>
                <a href="{{ route('owner.crew.index') }}" class="flex-1 py-3 text-center text-sm text-primary-dark">{{ (string) __('dashboard.layout_crew') }}</a>
                <a href="{{ route('owner.trips.index') }}" class="flex-1 py-3 text-center text-sm text-primary-dark">{{ (string) __('dashboard.layout_trips') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="w-full py-3 text-sm text-primary-dark">{{ (string) __('dashboard.layout_logout') }}</button>
            </form>
        </nav>
    @else
        <main class="min-h-screen">@yield('content')</main>
    @endauth
</body>
</html>
