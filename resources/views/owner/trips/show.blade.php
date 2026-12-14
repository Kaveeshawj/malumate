@extends('layouts.app')

@section('title', $trip->trip_no)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3"><div><p class="text-sm text-slate-500">{{ __('Trip') }}</p><h2 class="text-xl font-bold text-primary-dark">{{ $trip->trip_no }}</h2></div><a href="{{ route('owner.trips.edit', $trip) }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Edit') }}</a></div>
@if(session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-accent-green">{{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

<div class="grid gap-6 lg:grid-cols-3"><div class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-1"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Trip Details') }}</h3><dl class="space-y-3 text-sm"><div><dt class="text-slate-500">{{ __('Boat') }}</dt><dd class="font-medium">{{ $boat->name }}</dd></div><div><dt class="text-slate-500">{{ __('Status') }}</dt><dd class="font-medium">{{ __($trip->status) }}</dd></div></dl>
<form method="POST" action="{{ route('owner.trips.status', $trip) }}" class="mt-5 space-y-3">@csrf @method('PATCH')<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Update Status') }}</span><select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">@foreach(['PLANNED','AT_SEA','LANDED','REVIEW'] as $status)<option value="{{ $status }}" @selected($trip->status === $status)>{{ __($status) }}</option>@endforeach</select></label><button class="rounded-lg bg-accent-green px-4 py-2 text-sm font-semibold text-white">{{ __('Update') }}</button></form>
<form method="POST" action="{{ route('owner.trips.destroy', $trip) }}" class="mt-6" onsubmit="return confirm('{{ __('Delete this trip?') }}')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">{{ __('Delete') }}</button></form></div>

<div class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Crew Assignment') }}</h3>
<form method="POST" action="{{ route('owner.trips.crew', $trip) }}">@csrf @method('PUT')
<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr><th class="px-3 py-2">{{ __('Assign') }}</th><th class="px-3 py-2">{{ __('Worker') }}</th><th class="px-3 py-2">{{ __('Role') }}</th><th class="px-3 py-2">{{ __('Share Weight') }}</th><th class="px-3 py-2">{{ __('Supin Amount') }}</th></tr></thead><tbody>
@foreach($workers as $index => $worker)
@php($assigned = $trip->crew->firstWhere('worker_id', $worker->id))
<tr class="border-t border-slate-100"><td class="px-3 py-3"><input type="checkbox" name="crew[{{ $index }}][selected]" value="1" @checked($assigned)></td><td class="px-3 py-3 font-medium">{{ $worker->full_name }} @if($worker->id === auth()->user()->worker_id)<span class="text-xs text-primary-blue">({{ __('Owner') }})</span>@endif<input type="hidden" name="crew[{{ $index }}][worker_id]" value="{{ $worker->id }}"></td><td class="px-3 py-3"><select name="crew[{{ $index }}][crew_role]" class="rounded border border-slate-300 px-2 py-1"><option value="CREW" @selected(optional($assigned)->crew_role !== 'CAPTAIN')>{{ __('CREW') }}</option><option value="CAPTAIN" @selected(optional($assigned)->crew_role === 'CAPTAIN')>{{ __('CAPTAIN') }}</option></select></td><td class="px-3 py-3"><input name="crew[{{ $index }}][share_weight]" type="number" step="0.01" min="0" value="{{ optional($assigned)->share_weight ?? '1.00' }}" class="w-24 rounded border border-slate-300 px-2 py-1"></td><td class="px-3 py-3"><input name="crew[{{ $index }}][supin_amount]" type="number" step="0.01" min="0" value="{{ optional($assigned)->supin_amount ?? ($boat->supin_mode === 'FIXED' ? $boat->supin_fixed_amount : 0) }}" class="w-28 rounded border border-slate-300 px-2 py-1"></td></tr>
@endforeach
</tbody></table></div>
<p class="mt-3 text-xs text-slate-500">{{ __('Only the assigned CAPTAIN may receive a supin override.') }}</p><button class="mt-4 rounded-lg bg-primary-blue px-5 py-2 font-semibold text-white">{{ __('Save Crew') }}</button></form></div></div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5"><div><h3 class="font-semibold text-primary-dark">{{ __('Settlement') }}</h3><p class="mt-1 text-sm text-slate-500">{{ __('Preview and finalize the crew settlement.') }}</p></div><a href="{{ route('owner.settlements.preview', $trip) }}" class="rounded-lg bg-accent-green px-4 py-2 text-sm font-semibold text-white">{{ __('Open Settlement') }}</a></div>

<div class="mt-6 rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Worker Advances') }}</h3>
<form method="POST" action="{{ route('owner.trips.advances.store', $trip) }}" class="mb-5 grid gap-3 sm:grid-cols-4">@csrf
<label><span class="mb-1 block text-sm">{{ __('Worker') }}</span><select name="worker_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">{{ __('Select worker') }}</option>@foreach($trip->crew as $assignment)<option value="{{ $assignment->worker_id }}">{{ $assignment->worker->full_name }}</option>@endforeach</select></label>
<label><span class="mb-1 block text-sm">{{ __('Amount') }}</span><input name="amount" type="text" inputmode="decimal" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Given On') }}</span><input name="given_on" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Note') }}</span><input name="note" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<button class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white sm:col-span-4">{{ __('Record Advance') }}</button></form>
<div class="space-y-2">@forelse($advances as $advance)<div class="flex justify-between border-t border-slate-100 py-2 text-sm"><span>{{ $advance->worker->full_name }} · {{ __($advance->status) }}</span><strong>{{ \App\Support\Money::lkr((string) $advance->amount) }}</strong></div>@empty<p class="text-sm text-slate-500">{{ __('No advances recorded.') }}</p>@endforelse</div></div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
<div class="rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Catch Income') }}</h3>
<p class="mb-4 text-sm text-slate-500">{{ __('Total') }}: <span class="font-semibold text-primary-dark">{{ \App\Support\Money::lkr($catchTotal) }}</span></p>
<form method="POST" action="{{ route('owner.trips.catch-lines.store', $trip) }}" class="mb-5 grid gap-3 sm:grid-cols-2">@csrf
<label><span class="mb-1 block text-sm">{{ __('Fish Type') }}</span><select name="fish_type_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">{{ __('Select fish') }}</option>@foreach($fishTypes as $fish)<option value="{{ $fish->id }}">{{ $fish->name_si ?? $fish->name_en }}</option>@endforeach</select></label>
<label><span class="mb-1 block text-sm">{{ __('Weight (kg)') }}</span><input name="weight_kg" type="text" inputmode="decimal" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="sm:col-span-2"><span class="mb-1 block text-sm">{{ __('Price Override') }}</span><input name="price_per_kg" type="text" inputmode="decimal" placeholder="{{ __('Leave blank to use fish price') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="sm:col-span-2"><span class="mb-1 block text-sm">{{ __('Notes') }}</span><input name="notes" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<button class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white sm:col-span-2">{{ __('Add Catch') }}</button></form>
<div class="space-y-2">@forelse($catchLines as $line)<div class="flex items-center justify-between border-t border-slate-100 py-2 text-sm"><span>{{ $line->fishType->name_si ?? $line->fishType->name_en }} · {{ $line->weight_kg }} kg</span><strong>{{ \App\Support\Money::lkr((string) $line->line_total) }}</strong></div>@empty<p class="text-sm text-slate-500">{{ __('No catch lines.') }}</p>@endforelse</div></div>

<div class="rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Expenses') }}</h3>
<p class="mb-4 text-sm text-slate-500">{{ __('Total') }}: <span class="font-semibold text-primary-dark">{{ \App\Support\Money::lkr($expenseTotal) }}</span></p>
<form method="POST" action="{{ route('owner.expenses.store') }}" enctype="multipart/form-data" class="mb-5 grid gap-3 sm:grid-cols-2">@csrf<input type="hidden" name="boat_id" value="{{ $boat->id }}"><input type="hidden" name="trip_id" value="{{ $trip->id }}">
<label><span class="mb-1 block text-sm">{{ __('Category') }}</span><select name="category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">@foreach($expenseCategories as $category)<option value="{{ $category->id }}">{{ $category->name_si ?? $category->name_en }}</option>@endforeach</select></label>
<label><span class="mb-1 block text-sm">{{ __('Amount') }}</span><input name="amount" type="text" inputmode="decimal" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Date') }}</span><input name="expense_date" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Bill') }}</span><input name="bill" type="file" accept="image/jpeg,image/png,application/pdf" class="w-full text-sm"></label>
<label class="sm:col-span-2"><span class="mb-1 block text-sm">{{ __('No Bill Reason') }}</span><input name="no_bill_reason" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<button class="rounded-lg bg-accent-green px-4 py-2 text-sm font-semibold text-white sm:col-span-2">{{ __('Add Expense') }}</button></form>
<div class="space-y-2">@forelse($expenses as $expense)<div class="flex items-center justify-between border-t border-slate-100 py-2 text-sm"><span>{{ $expense->category->name_si ?? $expense->category->name_en }}</span><div class="text-right"><strong>{{ \App\Support\Money::lkr((string) $expense->amount) }}</strong>@foreach($expense->bills as $bill)<br><a href="{{ route('expense-bills.download', $bill) }}" class="text-primary-blue">{{ __('Download Bill') }}</a>@endforeach</div></div>@empty<p class="text-sm text-slate-500">{{ __('No expenses.') }}</p>@endforelse</div></div>
</div>
@endsection
