@extends('layouts.app')

@section('title', __('Settlement'))

@section('content')
<div class="mb-6 flex items-center justify-between"><div><p class="text-sm text-slate-500">{{ __('Trip') }}</p><h2 class="text-xl font-bold text-primary-dark">{{ $trip->trip_no }}</h2></div><a href="{{ route('owner.trips.show', $trip) }}" class="text-sm font-medium text-primary-blue">{{ __('Back to Trip') }}</a></div>
@if(session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ session('success') }}</div>@endif

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
<div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">{{ __('Gross Income') }}</p><p class="mt-2 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr($preview['gross_income']) }}</p></div>
<div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">{{ __('Total Expenses') }}</p><p class="mt-2 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr($preview['total_expenses']) }}</p></div>
<div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">{{ __('Trip Result') }}</p><p class="mt-2 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr($preview['trip_result']) }}</p></div>
<div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">{{ __('Distributable Profit') }}</p><p class="mt-2 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr($preview['distributable_profit']) }}</p></div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
<div class="rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Split') }}</h3><dl class="space-y-3 text-sm"><div class="flex justify-between"><dt>{{ __('Loss Recovered') }}</dt><dd>{{ \App\Support\Money::lkr($preview['loss_recovered']) }}</dd></div><div class="flex justify-between"><dt>{{ __('Trip Loss') }}</dt><dd>{{ \App\Support\Money::lkr($preview['trip_loss']) }}</dd></div><div class="flex justify-between"><dt>{{ __('Owner Share') }}</dt><dd>{{ \App\Support\Money::lkr($preview['owner_share']) }}</dd></div><div class="flex justify-between"><dt>{{ __('Crew Pool') }}</dt><dd>{{ \App\Support\Money::lkr($preview['crew_pool']) }}</dd></div><div class="flex justify-between"><dt>{{ __('Supin') }}</dt><dd>{{ \App\Support\Money::lkr($preview['supin_total']) }}</dd></div><div class="flex justify-between"><dt>{{ __('Loss Allowance') }}</dt><dd>{{ \App\Support\Money::lkr($preview['loss_allowance_total']) }}</dd></div><div class="flex justify-between border-t border-slate-100 pt-3 font-semibold"><dt>{{ __('Owner Net') }}</dt><dd>{{ \App\Support\Money::lkr($preview['owner_net_share']) }}</dd></div></dl></div>

<div class="rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Crew Settlement') }}</h3><div class="space-y-3">@foreach($preview['worker_lines'] as $line)<div class="border-b border-slate-100 pb-3 text-sm"><div class="flex justify-between"><strong>{{ $line['worker_name_snapshot'] }}</strong><span>{{ \App\Support\Money::lkr($line['net_payable']) }}</span></div><p class="mt-1 text-slate-500">{{ __($line['crew_role']) }} · {{ __('Gross') }} {{ \App\Support\Money::lkr($line['gross_share']) }} · {{ __('Advance') }} {{ \App\Support\Money::lkr($line['advance_deducted']) }}</p></div>@endforeach</div></div>
</div>

@if(!$settlement)
<form method="POST" action="{{ route('owner.settlements.finalize', $trip) }}" class="mt-6" onsubmit="return confirm('{{ __('Finalize this settlement?') }}')">@csrf <button class="rounded-lg bg-accent-green px-5 py-3 font-semibold text-white">{{ __('Finalize Settlement') }}</button></form>
@else
<div class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ __('This settlement is finalized.') }}</div>
@endif
@endsection
