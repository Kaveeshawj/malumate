@extends('layouts.app')

@section('title', __('Log in'))

@section('content')
<div class="flex min-h-screen items-center justify-center bg-primary-dark px-4 py-10">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl sm:p-8">
        <div class="mb-8 text-center">
            <img src="{{ asset('images/logo.png') }}" alt="මාළුMate" class="mx-auto h-24 w-24 rounded-2xl object-contain">
            <h1 class="mt-3 text-2xl font-bold text-primary-dark">{{ __('Log in') }}</h1>
        </div>

        @error('phone')
            <div class="mb-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror
        @error('password')
            <div class="mb-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <div>
                <label for="phone" class="mb-2 block text-sm font-medium text-slate-700">{{ __('Phone') }}</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base outline-none focus:border-primary-blue focus:ring-2 focus:ring-accent-blue/30">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-slate-700">{{ __('PIN / මුරපදය') }}</label>
                <input id="password" name="password" type="password" maxlength="255" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-center text-xl tracking-[0.5em] outline-none focus:border-primary-blue focus:ring-2 focus:ring-accent-blue/30">
            </div>
            <button type="submit" class="w-full rounded-xl bg-primary-blue px-4 py-3 font-semibold text-white hover:bg-primary-dark">
                {{ __('Log in') }}
            </button>
        </form>
    </div>
</div>
@endsection
