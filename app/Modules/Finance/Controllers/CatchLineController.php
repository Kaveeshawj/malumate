<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Models\FishPrice;
use App\Modules\Finance\Models\FishType;
use App\Modules\Finance\Models\TripCatchLine;
use App\Modules\Trips\Models\Trip;
use App\Support\Logging\BusinessLog;
use Illuminate\Http\Request;

class CatchLineController
{
    public function store(Request $request, Trip $trip)
    {
        abort_unless($trip->owner_id === $request->user()->owner_id, 404);

        $data = $request->validate([
            'fish_type_id' => ['required', 'integer'],
            'weight_kg' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'price_per_kg' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$|^\d*$/'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $fishType = FishType::query()
            ->where('is_active', true)
            ->where(function ($query) use ($trip) {
                $query->whereNull('owner_id')->orWhere('owner_id', $trip->owner_id);
            })
            ->findOrFail($data['fish_type_id']);

        $priceDate = $trip->price_date
            ? $trip->price_date->format('Y-m-d')
            : ($trip->landed_at ? $trip->landed_at->format('Y-m-d') : now()->format('Y-m-d'));

        $listedPrice = FishPrice::query()
            ->where('owner_id', $trip->owner_id)
            ->where('fish_type_id', $fishType->id)
            ->where('price_date', $priceDate)
            ->value('price_per_kg');

        $override = $request->filled('price_per_kg');
        $price = $override ? $data['price_per_kg'] : (string) ($listedPrice ?? '0.00');

        $line = TripCatchLine::query()->create([
            'trip_id' => $trip->id,
            'fish_type_id' => $fishType->id,
            'price_date' => $priceDate,
            'weight_kg' => $data['weight_kg'],
            'price_per_kg' => $price,
            'price_overridden' => $override,
            'notes' => $data['notes'] ?? null,
        ]);
        BusinessLog::info('catch.recorded', 'Catch line recorded successfully', ['trip_id' => $trip->id, 'catch_line_id' => $line->id]);

        return back()->with('success', __('Catch line added successfully.'));
    }
}
