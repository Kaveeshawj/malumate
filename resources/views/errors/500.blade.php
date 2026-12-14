<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">@vite(['resources/css/app.css','resources/js/app.js'])<title>500</title></head>
<body class="min-h-screen bg-slate-50 font-sinhala"><main class="flex min-h-screen items-center justify-center px-4"><div class="max-w-lg text-center"><h1 class="text-2xl font-bold text-primary-dark">{{ (string) __('errors.500') }}</h1><p class="mt-4 rounded-lg bg-red-50 px-4 py-3 font-mono text-red-700">{{ (string) ($ref ?? 'ERR-UNKNOWN') }}</p></div></main></body>
</html>
