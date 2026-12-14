@extends('layouts.app')

@section('title', __('My Documents'))

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-4 text-xl font-bold text-primary-dark">{{ __('My Documents') }}</h2>

    @if($documents->isEmpty())
        <p class="text-sm text-slate-500">{{ __('No documents available.') }}</p>
    @else
        <ul class="space-y-3">
            @foreach($documents as $document)
                <li class="rounded-lg border border-slate-100 px-4 py-3 text-sm">
                    {{ __($document->doc_type) }}
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
