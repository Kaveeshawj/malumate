@extends('layouts.app')

@section('title', isset($trip->id) ? __('Edit Trip') : __('Add Trip'))

@section('content')
<div class="mx-auto max-w-3xl"><h2 class="mb-6 text-xl font-bold text-primary-dark">@yield('title')</h2>
<form method="POST" action="{{ isset($trip->id) ? route('owner.trips.update', $trip) : route('owner.trips.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6">
@csrf @if(isset($trip->id)) @method('PUT') @endif
@if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
<div class="grid gap-4 sm:grid-cols-2">
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Boat') }}</span><select name="boat_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">{{ __('Select boat') }}</option>@foreach($boats as $boat)<option value="{{ $boat->id }}" @selected(old('boat_id', $trip->boat_id) == $boat->id)>{{ $boat->name }}</option>@endforeach</select></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Status') }}</span><select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2">@foreach(['PLANNED','AT_SEA','LANDED','REVIEW'] as $status)<option value="{{ $status }}" @selected(old('status', $trip->status ?? 'PLANNED') === $status)>{{ __($status) }}</option>@endforeach</select></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Departed At') }}</span><input name="departed_at" type="datetime-local" value="{{ old('departed_at', optional($trip->departed_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Expected Return') }}</span><input name="expected_return_at" type="datetime-local" value="{{ old('expected_return_at', optional($trip->expected_return_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Landed At') }}</span><input name="landed_at" type="datetime-local" value="{{ old('landed_at', optional($trip->landed_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Price Date') }}</span><input name="price_date" type="date" value="{{ old('price_date', optional($trip->price_date)->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block sm:col-span-2"><span class="mb-1 block text-sm font-medium">{{ __('Notes') }}</span><textarea name="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('notes', $trip->notes) }}</textarea></label>
</div>
<div class="flex gap-3"><button type="submit" class="rounded-lg bg-primary-blue px-5 py-2 font-semibold text-white">{{ __('Save') }}</button><a href="{{ route('owner.trips.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">{{ __('Cancel') }}</a></div>
</form></div>
@endsection
