@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
@php
    $locale = app()->getLocale();
    $todayLabel = $today->locale($locale)->isoFormat('dddd, LL');
@endphp

<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-5 px-5 py-6 sm:px-7 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-sm font-medium text-primary-blue">{{ $todayLabel }}</p>
                <h2 class="mt-1 text-2xl font-bold text-primary-dark">{{ __('dashboard.welcome') }}, {{ $user->name }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-slate-600">{{ __('dashboard.description') }}</p>
            </div>
            <img src="{{ asset('images/logo.png') }}" alt="MaluMate" class="h-20 w-20 self-start rounded-2xl object-contain md:h-24 md:w-24">
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $cards = [
                ['title' => 'dashboard.total_boats', 'count' => $summary['total_boats'], 'route' => 'owner.boats.index', 'icon' => 'boat', 'tone' => 'blue'],
                ['title' => 'dashboard.boats_at_sea', 'count' => $summary['boats_at_sea'], 'route' => 'owner.trips.index', 'icon' => 'compass', 'tone' => 'cyan'],
                ['title' => 'dashboard.ongoing_trips', 'count' => $summary['ongoing_trips'], 'route' => 'owner.trips.index', 'icon' => 'anchor', 'tone' => 'navy'],
                ['title' => 'dashboard.pending_settlements', 'count' => $summary['pending_settlements'], 'route' => 'owner.trips.index', 'icon' => 'settlement', 'tone' => 'green'],
            ];
        @endphp

        @foreach($cards as $card)
            <a href="{{ route($card['route']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ __($card['title']) }}</p>
                        <p class="mt-3 text-3xl font-bold text-primary-dark">{{ $card['count'] }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $card['tone'] === 'navy' ? 'bg-primary-dark text-white' : ($card['tone'] === 'green' ? 'bg-accent-green/10 text-accent-green' : 'bg-primary-blue/10 text-primary-blue') }}">
                        @if($card['icon'] === 'boat')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 16.5 12 20l9-3.5-2.1-4.8H5.1L3 16.5Z"/><path d="M7 11.7V5h10v6.7M12 5V2M8 8h8"/></svg>
                        @elseif($card['icon'] === 'compass')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/></svg>
                        @elseif($card['icon'] === 'anchor')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="5" r="2"/><path d="M12 7v12M5 12H2m20 0h-3M5 12c0 4 3 7 7 7s7-3 7-7"/></svg>
                        @else
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 15h4"/></svg>
                        @endif
                    </span>
                </div>
            </a>
        @endforeach
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-primary-dark">{{ __('dashboard.ongoing_trips_title') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.ongoing_trips_desc') }}</p>
                </div>
                <a href="{{ route('owner.trips.index') }}" class="text-sm font-semibold text-primary-blue">{{ __('dashboard.view_all') }}</a>
            </div>

            @if($ongoingTrips->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 16.5 12 20l9-3.5-2.1-4.8H5.1L3 16.5Z"/><path d="M7 11.7V5h10v6.7"/></svg>
                    </div>
                    <h4 class="mt-3 font-semibold text-primary-dark">{{ __('dashboard.no_ongoing_title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.no_ongoing_desc') }}</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($ongoingTrips as $trip)
                        @php($captain = $trip->crew->first(fn ($assignment) => $assignment->crew_role === 'CAPTAIN'))
                        <div class="grid gap-4 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-primary-dark">{{ $trip->trip_no }}</p>
                                    <span class="rounded-full bg-accent-blue/10 px-2.5 py-1 text-xs font-semibold text-primary-blue">{{ __('dashboard.status_at_sea') }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ $trip->boat->name }}</p>
                                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-500">
                                    <span>{{ __('dashboard.departed') }}: {{ $trip->departed_at ? $trip->departed_at->locale($locale)->isoFormat('DD MMM, HH:mm') : '-' }}</span>
                                    <span>{{ __('dashboard.expected_return') }}: {{ $trip->expected_return_at ? $trip->expected_return_at->locale($locale)->isoFormat('DD MMM, HH:mm') : '-' }}</span>
                                    <span>{{ __('dashboard.crew_count') }}: {{ $trip->crew_count }} {{ __('dashboard.crew_unit') }}</span>
                                    @if($captain && $captain->worker)
                                        <span>{{ __('dashboard.captain') }}: {{ $captain->worker->full_name }}</span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('owner.trips.show', $trip) }}" class="inline-flex justify-center rounded-lg border border-primary-blue/20 px-3 py-2 text-sm font-semibold text-primary-blue hover:bg-primary-blue/5">{{ __('dashboard.view_details') }}</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-bold text-primary-dark">{{ __('dashboard.quick_actions') }}</h3>
            <div class="mt-4 space-y-3">
                <a href="{{ route('owner.boats.create') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-primary-dark hover:border-primary-blue/30 hover:bg-primary-blue/5"><span>{{ __('dashboard.add_boat') }}</span><span class="text-primary-blue">+</span></a>
                <a href="{{ route('owner.crew.create') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-primary-dark hover:border-primary-blue/30 hover:bg-primary-blue/5"><span>{{ __('dashboard.register_worker') }}</span><span class="text-primary-blue">+</span></a>
                <a href="{{ route('owner.trips.create') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-primary-dark hover:border-primary-blue/30 hover:bg-primary-blue/5"><span>{{ __('dashboard.create_trip') }}</span><span class="text-primary-blue">+</span></a>
                <a href="{{ route('owner.trips.index') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-primary-dark hover:border-primary-blue/30 hover:bg-primary-blue/5"><span>{{ __('dashboard.view_all') }}</span><span class="text-primary-blue">→</span></a>
            </div>
        </aside>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
            <div class="mb-5">
                <h3 class="text-lg font-bold text-primary-dark">{{ __('dashboard.needs_attention') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.needs_attention_desc') }}</p>
            </div>

            @if($needsAttention->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center">
                    <h4 class="font-semibold text-primary-dark">{{ __('dashboard.no_attention_title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.no_attention_desc') }}</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($needsAttention as $item)
                        @php($trip = $item->trip)
                        <a href="{{ route('owner.trips.show', $trip) }}" class="flex items-center justify-between gap-4 py-4">
                            <div>
                                <p class="font-semibold text-primary-dark">{{ $trip->trip_no }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $trip->boat->name }}</p>
                            </div>
                            <span class="rounded-full {{ $item->reason === 'overdue' ? 'bg-amber-50 text-amber-700' : 'bg-primary-blue/10 text-primary-blue' }} px-3 py-1 text-xs font-semibold">
                                {{ $item->reason === 'overdue' ? __('dashboard.overdue_at_sea') : __('dashboard.settlement_required') }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-lg font-bold text-primary-dark">{{ __('dashboard.financial_summary') }}</h3>
            @if($latestSettlement)
                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ __('dashboard.latest_finalized') }}</p>
                        <p class="mt-1 font-semibold text-primary-dark">{{ $latestSettlement->trip?->trip_no ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">{{ __('dashboard.trip_result') }}</p>
                        <p class="mt-1 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr((string) $latestSettlement->trip_result) }}</p>
                    </div>
                    <div class="rounded-xl bg-accent-green/10 p-4">
                        <p class="text-xs text-accent-green">{{ __('dashboard.owner_net_share') }}</p>
                        <p class="mt-1 text-xl font-bold text-primary-dark">{{ \App\Support\Money::lkr((string) $latestSettlement->owner_net_share) }}</p>
                    </div>
                </div>
            @else
                <div class="mt-5 rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center">
                    <h4 class="font-semibold text-primary-dark">{{ __('dashboard.no_financial_title') }}</h4>
                    <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.no_financial_desc') }}</p>
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-primary-dark">{{ __('dashboard.recent_trips') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.recent_trips_desc') }}</p>
            </div>
            <a href="{{ route('owner.trips.index') }}" class="text-sm font-semibold text-primary-blue">{{ __('dashboard.view_all') }}</a>
        </div>

        @if($recentTrips->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center">
                <h4 class="font-semibold text-primary-dark">{{ __('dashboard.no_history_title') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __('dashboard.no_history_desc') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="border-b border-slate-200 text-slate-500">
                        <tr><th class="pb-3 font-medium">{{ __('dashboard.trip_number') }}</th><th class="pb-3 font-medium">{{ __('dashboard.status') }}</th><th class="pb-3 font-medium">{{ __('dashboard.departure') }}</th><th class="pb-3 font-medium">{{ __('dashboard.landing') }}</th><th class="pb-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentTrips as $trip)
                            <tr>
                                <td class="py-4"><p class="font-semibold text-primary-dark">{{ $trip->trip_no }}</p><p class="mt-1 text-xs text-slate-500">{{ $trip->boat->name }}</p></td>
                                <td class="py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $trip->status === 'AT_SEA' ? 'bg-accent-blue/10 text-primary-blue' : ($trip->status === 'SETTLED' ? 'bg-accent-green/10 text-accent-green' : 'bg-slate-100 text-slate-600') }}">{{ __('dashboard.status_'.strtolower($trip->status)) }}</span></td>
                                <td class="py-4 text-slate-600">{{ $trip->departed_at ? $trip->departed_at->locale($locale)->isoFormat('DD MMM YYYY') : '-' }}</td>
                                <td class="py-4 text-slate-600">{{ $trip->landed_at ? $trip->landed_at->locale($locale)->isoFormat('DD MMM YYYY') : __('dashboard.no_landing') }}</td>
                                <td class="py-4 text-right"><a href="{{ route('owner.trips.show', $trip) }}" class="font-semibold text-primary-blue">{{ __('dashboard.view_details') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
