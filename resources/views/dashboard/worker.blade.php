@extends('layouts.app')

@section('title', __('Worker Dashboard'))

@section('content')
<div class="space-y-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-slate-600">{{ __('Welcome') }}, {{ auth()->user()->name }}</p>
    </div>
    <a href="{{ route('worker.my-documents') }}" class="block rounded-2xl border border-slate-200 bg-white p-6 font-medium text-primary-blue shadow-sm">
        {{ __('My Documents') }}
    </a>
</div>
@endsection
