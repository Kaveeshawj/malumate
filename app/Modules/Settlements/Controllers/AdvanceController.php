<?php

namespace App\Modules\Settlements\Controllers;

use App\Modules\Settlements\Models\WorkerAdvance;
use App\Modules\Trips\Models\Trip;
use App\Support\Logging\BusinessLog;
use Illuminate\Http\Request;

class AdvanceController
{
    public function store(Request $request, Trip $trip)
    {
        abort_unless($trip->owner_id === $request->user()->owner_id, 404);

        $data = $request->validate([
            'worker_id' => ['required', 'integer'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'given_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $worker = $trip->crew()->where('worker_id', $data['worker_id'])->first()
            ? $trip->crew()->with('worker')->where('worker_id', $data['worker_id'])->first()->worker
            : null;

        if (! $worker) {
            BusinessLog::warning('advance.rejected', 'Advance recording rejected', ['trip_id' => $trip->id, 'reason' => 'worker not assigned']);

            return back()->withErrors(['worker_id' => __('Before recording an advance, assign the worker to this trip.')]);
        }

        WorkerAdvance::query()->create([
            'owner_id' => $request->user()->owner_id,
            'worker_id' => $worker->id,
            'trip_id' => $trip->id,
            'amount' => $data['amount'],
            'given_on' => $data['given_on'],
            'note' => $data['note'] ?? null,
            'status' => 'OPEN',
            'created_by' => $request->user()->id,
        ]);

        BusinessLog::info('advance.recorded', 'Advance recorded successfully', ['trip_id' => $trip->id, 'worker_id' => $worker->id]);

        return back()->with('success', __('Advance recorded successfully.'));
    }
}
