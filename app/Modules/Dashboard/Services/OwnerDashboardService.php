<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Crew\Models\Owner;
use App\Modules\Settlements\Models\TripSettlement;
use Illuminate\Support\Collection;

class OwnerDashboardService
{
    public function getDashboardData(Owner $owner): array
    {
        $totalBoats = $owner->boats()->count();

        $boatsAtSea = $owner->boats()
            ->whereHas('trips', fn ($query) => $query->where('status', 'AT_SEA'))
            ->distinct()
            ->count('boats.id');

        $ongoingTripsQuery = $owner->trips()
            ->where('status', 'AT_SEA')
            ->with(['boat', 'crew.worker'])
            ->withCount('crew');

        $ongoingTrips = (clone $ongoingTripsQuery)
            ->orderBy('departed_at')
            ->orderByDesc('id')
            ->get();

        $ongoingTripsCount = (clone $ongoingTripsQuery)->count();

        $pendingSettlementTrips = $owner->trips()
            ->whereIn('status', ['LANDED', 'REVIEW'])
            ->whereDoesntHave('settlement', fn ($query) => $query->where('status', 'FINAL'))
            ->with(['boat'])
            ->orderByDesc('landed_at')
            ->orderByDesc('created_at')
            ->get();

        $overdueAtSeaTrips = $owner->trips()
            ->where('status', 'AT_SEA')
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->with(['boat'])
            ->orderBy('expected_return_at')
            ->get();

        $needsAttention = $this->mergeNeedsAttention($pendingSettlementTrips, $overdueAtSeaTrips);

        $recentTrips = $owner->trips()
            ->with(['boat'])
            ->orderByDesc('departed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $latestSettlement = TripSettlement::query()
            ->where('owner_id', $owner->id)
            ->where('status', 'FINAL')
            ->with(['trip.boat'])
            ->orderByDesc('finalized_at')
            ->orderByDesc('id')
            ->first();

        return [
            'summary' => [
                'total_boats' => $totalBoats,
                'boats_at_sea' => $boatsAtSea,
                'ongoing_trips' => $ongoingTripsCount,
                'pending_settlements' => $pendingSettlementTrips->count(),
            ],
            'ongoingTrips' => $ongoingTrips,
            'needsAttention' => $needsAttention,
            'recentTrips' => $recentTrips,
            'latestSettlement' => $latestSettlement,
        ];
    }

    private function mergeNeedsAttention(Collection $pendingSettlementTrips, Collection $overdueAtSeaTrips): Collection
    {
        $items = collect();

        foreach ($pendingSettlementTrips as $trip) {
            $items->put($trip->id, (object) [
                'trip' => $trip,
                'reason' => 'settlement',
            ]);
        }

        foreach ($overdueAtSeaTrips as $trip) {
            if (! $items->has($trip->id)) {
                $items->put($trip->id, (object) [
                    'trip' => $trip,
                    'reason' => 'overdue',
                ]);
            }
        }

        return $items->sortBy(function ($item) {
            $trip = $item->trip;

            if ($item->reason === 'overdue') {
                return $trip->expected_return_at?->timestamp ?? PHP_INT_MAX;
            }

            return $trip->landed_at?->timestamp
                ?? $trip->updated_at?->timestamp
                ?? PHP_INT_MAX;
        })->values();
    }
}
