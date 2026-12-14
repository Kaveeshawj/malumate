@extends('layouts.app')

@section('title', __('Boats'))

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h2 class="text-xl font-bold text-primary-dark">{{ __('Boats') }}</h2>
    <a href="{{ route('owner.boats.create') }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Add Boat') }}</a>
</div>

@if(session('success'))
    <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ session('success') }}</div>
@endif

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3">{{ __('Name') }}</th><th class="px-4 py-3">{{ __('Registration') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3"></th></tr></thead>
        <tbody>
        @forelse($boats as $boat)
            <tr class="border-t border-slate-100"><td class="px-4 py-3 font-medium">{{ $boat->name }}</td><td class="px-4 py-3">{{ $boat->registration_no ?? '-' }}</td><td class="px-4 py-3">{{ $boat->is_active ? __('Active') : __('Inactive') }}</td><td class="px-4 py-3 text-right"><a class="text-primary-blue" href="{{ route('owner.boats.show', $boat) }}">{{ __('View') }}</a></td></tr>
        @empty
            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">{{ __('No boats found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $boats->links() }}</div>
@endsection
