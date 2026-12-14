@extends('layouts.app')

@section('title', __('Trips'))

@section('content')
<div class="mb-6 flex items-center justify-between"><h2 class="text-xl font-bold text-primary-dark">{{ __('Trips') }}</h2><a href="{{ route('owner.trips.create') }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Add Trip') }}</a></div>
@if(session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ session('success') }}</div>@endif
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3">{{ __('Trip') }}</th><th class="px-4 py-3">{{ __('Boat') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th></th></tr></thead><tbody>
@forelse($trips as $trip)<tr class="border-t border-slate-100"><td class="px-4 py-3 font-medium">{{ $trip->trip_no }}</td><td class="px-4 py-3">{{ $trip->boat->name }}</td><td class="px-4 py-3">{{ __($trip->status) }}</td><td class="px-4 py-3 text-right"><a class="text-primary-blue" href="{{ route('owner.trips.show', $trip) }}">{{ __('View') }}</a></td></tr>@empty<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">{{ __('No trips found.') }}</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $trips->links() }}</div>
@endsection
