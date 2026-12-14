@extends('layouts.app')

@section('title', isset($boat->id) ? __('Edit Boat') : __('Add Boat'))

@section('content')
<div class="mx-auto max-w-3xl">
    <h2 class="mb-6 text-xl font-bold text-primary-dark">@yield('title')</h2>
    <form method="POST" action="{{ isset($boat->id) ? route('owner.boats.update', $boat) : route('owner.boats.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if(isset($boat->id)) @method('PUT') @endif
        @if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Name') }}</span><input name="name" value="{{ old('name', $boat->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Registration') }}</span><input name="registration_no" value="{{ old('registration_no', $boat->registration_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Boat Type') }}</span><input name="boat_type" value="{{ old('boat_type', $boat->boat_type) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Owner Share (basis points)') }}</span><input name="owner_share_bp" type="number" min="0" max="10000" value="{{ old('owner_share_bp', $boat->owner_share_bp ?? 3750) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Loss Allowance Pool') }}</span><input name="loss_allowance_pool" type="number" step="0.01" min="0" value="{{ old('loss_allowance_pool', $boat->loss_allowance_pool ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Supin Mode') }}</span><select name="supin_mode" required class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="MANUAL" @selected(old('supin_mode', $boat->supin_mode ?? 'MANUAL') === 'MANUAL')>{{ __('MANUAL') }}</option><option value="FIXED" @selected(old('supin_mode', $boat->supin_mode) === 'FIXED')>{{ __('FIXED') }}</option><option value="PERCENT_OF_DISTRIBUTABLE" @selected(old('supin_mode', $boat->supin_mode) === 'PERCENT_OF_DISTRIBUTABLE')>{{ __('PERCENT_OF_DISTRIBUTABLE') }}</option></select></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Supin Fixed Amount') }}</span><input name="supin_fixed_amount" type="number" step="0.01" min="0" value="{{ old('supin_fixed_amount', $boat->supin_fixed_amount ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Supin Percent (basis points)') }}</span><input name="supin_percent_bp" type="number" min="0" max="10000" value="{{ old('supin_percent_bp', $boat->supin_percent_bp ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        </div>

        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="loss_allowance_in_carryforward" value="1" @checked(old('loss_allowance_in_carryforward', $boat->loss_allowance_in_carryforward ?? false))> {{ __('Add loss allowance to carryforward') }}</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $boat->is_active ?? true))> {{ __('Active') }}</label>

        <div class="flex gap-3"><button type="submit" class="rounded-lg bg-primary-blue px-5 py-2 font-semibold text-white">{{ __('Save') }}</button><a href="{{ route('owner.boats.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">{{ __('Cancel') }}</a></div>
    </form>
</div>
@endsection
