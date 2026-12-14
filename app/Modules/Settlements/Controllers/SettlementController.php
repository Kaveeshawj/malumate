<?php

namespace App\Modules\Settlements\Controllers;

use App\Modules\Settlements\Models\TripSettlement;
use App\Modules\Settlements\Services\CalculateSettlementService;
use App\Modules\Trips\Models\Trip;
use App\Support\Logging\BusinessLog;
use Illuminate\Http\Request;

class SettlementController
{
    public function preview(Request $request, Trip $trip, CalculateSettlementService $service)
    {
        abort_unless($trip->owner_id === $request->user()->owner_id, 404);
        $trip->load(['catchLines', 'expenses', 'crew.worker', 'boat']);
        $settlement = $trip->settlement;
        $preview = $service->preview($trip);
        BusinessLog::info('settlement.preview_calculated', 'Settlement preview calculated', ['trip_id' => $trip->id, 'crew_count' => $preview['crew_count']]);

        return view('owner.settlements.preview', [
            'trip' => $trip,
            'preview' => $preview,
            'settlement' => $settlement,
        ]);
    }

    public function finalize(Request $request, Trip $trip, CalculateSettlementService $service)
    {
        abort_unless($trip->owner_id === $request->user()->owner_id, 404);

        $settlement = TripSettlement::query()
            ->where('trip_id', $trip->id)
            ->where('status', 'FINAL')
            ->first();

        if ($settlement) {
            return redirect()->route('owner.settlements.preview', $trip)
                ->with('success', __('This trip has already been finalized.'));
        }

        BusinessLog::info('settlement.finalize_started', 'Settlement finalization started', ['trip_id' => $trip->id]);

        try {
            $settlement = $service->finalize($trip, $request->user()->id);
        } catch (\Throwable $exception) {
            BusinessLog::error('settlement.finalize_failed', 'Settlement finalization failed', ['trip_id' => $trip->id], $exception);
            throw $exception;
        }
        BusinessLog::info('settlement.finalized', 'Settlement finalized successfully', ['trip_id' => $trip->id, 'settlement_id' => $settlement->id]);

        return redirect()->route('owner.settlements.preview', $trip)
            ->with('success', __('Settlement finalized successfully.'));
    }
}
