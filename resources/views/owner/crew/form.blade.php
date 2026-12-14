@extends('layouts.app')

@section('title', isset($worker->id) ? __('Edit Worker') : __('Add Worker'))

@section('content')
<div class="mx-auto max-w-3xl">
<h2 class="mb-6 text-xl font-bold text-primary-dark">@yield('title')</h2>
<form method="POST" action="{{ isset($worker->id) ? route('owner.crew.update', $worker) : route('owner.crew.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6">
@csrf @if(isset($worker->id)) @method('PUT') @endif
@if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
<div class="grid gap-4 sm:grid-cols-2">
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Full Name') }}</span><input name="full_name" value="{{ old('full_name', $worker->full_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Nickname') }}</span><input name="nickname" value="{{ old('nickname', $worker->nickname) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('NIC') }}</span><input name="nic_no" pattern="(?:[0-9]{9}[VvXx]|[0-9]{12})" value="{{ old('nic_no', $worker->nic_no) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Phone') }}</span><input name="phone" type="tel" value="{{ old('phone', $worker->phone) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block sm:col-span-2"><span class="mb-1 block text-sm font-medium">{{ __('Address') }}</span><input name="address" value="{{ old('address', $worker->address) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Emergency Contact Name') }}</span><input name="emergency_contact_name" value="{{ old('emergency_contact_name', $worker->emergency_contact_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Emergency Contact Phone') }}</span><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $worker->emergency_contact_phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Default Role') }}</span><select name="default_role" required class="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="CREW" @selected(old('default_role', $worker->default_role ?? 'CREW') === 'CREW')>{{ __('CREW') }}</option><option value="CAPTAIN" @selected(old('default_role', $worker->default_role) === 'CAPTAIN')>{{ __('CAPTAIN') }}</option></select></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('Joined On') }}</span><input name="joined_on" type="date" value="{{ old('joined_on', optional($worker->joined_on)->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('NIC Front') }}</span><input name="nic_front" type="file" accept="image/jpeg,image/png,application/pdf" class="w-full text-sm"></label>
<label class="block"><span class="mb-1 block text-sm font-medium">{{ __('NIC Back') }}</span><input name="nic_back" type="file" accept="image/jpeg,image/png,application/pdf" class="w-full text-sm"></label>
</div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $worker->is_active ?? true))> {{ __('Active') }}</label>
<div class="flex gap-3"><button type="submit" class="rounded-lg bg-primary-blue px-5 py-2 font-semibold text-white">{{ __('Save') }}</button><a href="{{ route('owner.crew.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">{{ __('Cancel') }}</a></div>
</form>
</div>
@endsection
