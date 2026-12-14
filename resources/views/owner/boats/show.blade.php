@extends('layouts.app')

@section('title', $boat->name)

@section('content')
<div class="mb-6 flex items-center justify-between"><h2 class="text-xl font-bold text-primary-dark">{{ $boat->name }}</h2><a href="{{ route('owner.boats.edit', $boat) }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Edit') }}</a></div>
<div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
    <div><span class="text-sm text-slate-500">{{ __('Registration') }}</span><p class="font-medium">{{ $boat->registration_no ?? '-' }}</p></div>
    <div><span class="text-sm text-slate-500">{{ __('Boat Type') }}</span><p class="font-medium">{{ $boat->boat_type ?? '-' }}</p></div>
    <div><span class="text-sm text-slate-500">{{ __('Supin Mode') }}</span><p class="font-medium">{{ __($boat->supin_mode) }}</p></div>
    <div><span class="text-sm text-slate-500">{{ __('Supin Fixed Amount') }}</span><p class="font-medium">{{ \App\Support\Money::lkr((string) $boat->supin_fixed_amount) }}</p></div>
    <div><span class="text-sm text-slate-500">{{ __('Supin Percent') }}</span><p class="font-medium">{{ bcmul((string) $boat->supin_percent_bp, '0.01', 2) }}%</p></div>
    <div><span class="text-sm text-slate-500">{{ __('Owner Share') }}</span><p class="font-medium">{{ bcmul((string) $boat->owner_share_bp, '0.01', 2) }}%</p></div>
</div>

<div class="mt-6 rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Boat-Level Expenses') }}</h3>
<p class="mb-4 text-sm text-slate-500">{{ __('Total') }}: <span class="font-semibold text-primary-dark">{{ \App\Support\Money::lkr($expenseTotal) }}</span></p>
<form method="POST" action="{{ route('owner.expenses.store') }}" enctype="multipart/form-data" class="mb-5 grid gap-3 sm:grid-cols-2">@csrf<input type="hidden" name="boat_id" value="{{ $boat->id }}">
<label><span class="mb-1 block text-sm">{{ __('Category') }}</span><select name="category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">@foreach($expenseCategories as $category)<option value="{{ $category->id }}">{{ $category->name_si ?? $category->name_en }}</option>@endforeach</select></label>
<label><span class="mb-1 block text-sm">{{ __('Amount') }}</span><input name="amount" type="text" inputmode="decimal" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Date') }}</span><input name="expense_date" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label><span class="mb-1 block text-sm">{{ __('Bill') }}</span><input name="bill" type="file" accept="image/jpeg,image/png,application/pdf" class="w-full text-sm"></label>
<label class="sm:col-span-2"><span class="mb-1 block text-sm">{{ __('No Bill Reason') }}</span><input name="no_bill_reason" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<button class="rounded-lg bg-accent-green px-4 py-2 text-sm font-semibold text-white sm:col-span-2">{{ __('Add Expense') }}</button></form>
<div class="space-y-2">@forelse($boatExpenses as $expense)<div class="flex items-center justify-between border-t border-slate-100 py-2 text-sm"><span>{{ $expense->category->name_si ?? $expense->category->name_en }}</span><div class="text-right"><strong>{{ \App\Support\Money::lkr((string) $expense->amount) }}</strong>@foreach($expense->bills as $bill)<br><a href="{{ route('expense-bills.download', $bill) }}" class="text-primary-blue">{{ __('Download Bill') }}</a>@endforeach</div></div>@empty<p class="text-sm text-slate-500">{{ __('No boat-level expenses.') }}</p>@endforelse</div></div>

<form method="POST" action="{{ route('owner.boats.destroy', $boat) }}"class="mt-6" onsubmit="return confirm('{{ __('Delete this boat?') }}')">
    @csrf @method('DELETE')
    <button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">{{ __('Delete') }}</button>
</form>
@endsection
