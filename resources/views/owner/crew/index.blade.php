@extends('layouts.app')

@section('title', __('Crew'))

@section('content')
<div class="mb-6 flex items-center justify-between"><h2 class="text-xl font-bold text-primary-dark">{{ __('Crew') }}</h2><a href="{{ route('owner.crew.create') }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Add Worker') }}</a></div>
@if(session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ session('success') }}</div>@endif
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3">{{ __('Name') }}</th><th class="px-4 py-3">{{ __('Phone') }}</th><th class="px-4 py-3">{{ __('Role') }}</th><th class="px-4 py-3"></th></tr></thead><tbody>
@forelse($workers as $worker)<tr class="border-t border-slate-100"><td class="px-4 py-3 font-medium">{{ $worker->full_name }}</td><td class="px-4 py-3">{{ $worker->phone ?? '-' }}</td><td class="px-4 py-3">{{ __($worker->default_role) }}</td><td class="px-4 py-3 text-right"><a class="text-primary-blue" href="{{ route('owner.crew.show', $worker) }}">{{ __('View') }}</a></td></tr>@empty<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">{{ __('No workers found.') }}</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $workers->links() }}</div>
@endsection
