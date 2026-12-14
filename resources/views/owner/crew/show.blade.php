@extends('layouts.app')

@section('title', $worker->full_name)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold text-primary-dark">{{ $worker->full_name }}</h2><div class="flex gap-2"><form method="POST" action="{{ route('owner.crew.reset-login', $worker) }}">@csrf<button type="submit" class="rounded-lg border border-primary-blue px-4 py-2 text-sm font-semibold text-primary-blue">{{ __('Reset worker login') }}</button></form><a href="{{ route('owner.crew.edit', $worker) }}" class="rounded-lg bg-primary-blue px-4 py-2 text-sm font-semibold text-white">{{ __('Edit') }}</a></div></div>
<div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
<div><span class="text-sm text-slate-500">{{ __('Nickname') }}</span><p class="font-medium">{{ $worker->nickname ?? '-' }}</p></div>
<div><span class="text-sm text-slate-500">{{ __('NIC') }}</span><p class="font-medium">{{ $worker->nic_no ?? '-' }}</p></div>
<div><span class="text-sm text-slate-500">{{ __('Phone') }}</span><p class="font-medium">{{ $worker->phone ?? '-' }}</p></div>
<div><span class="text-sm text-slate-500">{{ __('Default Role') }}</span><p class="font-medium">{{ __($worker->default_role) }}</p></div>
<div class="sm:col-span-2"><span class="text-sm text-slate-500">{{ __('Address') }}</span><p class="font-medium">{{ $worker->address ?? '-' }}</p></div>
</div>
<div class="mt-6 rounded-xl border border-slate-200 bg-white p-6"><h3 class="mb-4 font-semibold text-primary-dark">{{ __('Documents') }}</h3>
@if($worker->documents->isEmpty())<p class="text-sm text-slate-500">{{ __('No documents uploaded.') }}</p>@else
<ul class="space-y-3">@foreach($worker->documents as $document)<li class="flex items-center justify-between rounded-lg border border-slate-100 px-4 py-3"><span class="text-sm">{{ __($document->doc_type) }}</span><a href="{{ route('documents.download', $document) }}" class="text-sm font-medium text-primary-blue">{{ __('Download') }}</a></li>@endforeach</ul>@endif
</div>
@endsection
