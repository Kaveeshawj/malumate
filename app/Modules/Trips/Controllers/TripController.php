<?php

namespace App\Modules\Trips\Controllers;

use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Worker;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\FishType;
use App\Modules\Finance\Models\TripCatchLine;
use App\Modules\Settlements\Models\WorkerAdvance;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripCrew;
use App\Support\Logging\BusinessLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TripController
{
    public function index(Request $request)
    {
        $trips = Trip::query()
            ->where('owner_id', $request->user()->owner_id)
            ->with('boat')
            ->latest()
            ->paginate(20);

        return view('owner.trips.index', compact('trips'));
    }

    public function create(Request $request)
    {
        $boats = Boat::query()->where('owner_id', $request->user()->owner_id)->where('is_active', true)->get();

        return view('owner.trips.form', ['trip' => new Trip, 'boats' => $boats]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedTrip($request);

        try {
            $trip = DB::transaction(function () use ($request, $data) {
                $tripNo = $this->nextTripNo($request->user()->owner_id);

                return Trip::query()->create([
                    'owner_id' => $request->user()->owner_id,
                    'boat_id' => $data['boat_id'],
                    'trip_no' => $tripNo,
                    'departed_at' => $data['departed_at'] ?? null,
                    'expected_return_at' => $data['expected_return_at'] ?? null,
                    'landed_at' => $data['landed_at'] ?? null,
                    'price_date' => $data['price_date'] ?? null,
                    'status' => $data['status'],
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $request->user()->id,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isAtSeaConstraint($exception)) {
                BusinessLog::warning('trip.create_rejected', 'Trip creation rejected', ['boat_id' => $data['boat_id'], 'reason' => 'boat already at sea']);

                return back()->withInput()->withErrors(['status' => __('මෙම බෝට්ටුවට දැනටමත් සමුද්‍රයේ ඇති ගමනක් ඇත.')]);
            }

            throw $exception;
        }

        BusinessLog::info('trip.created', 'Trip created successfully', ['trip_id' => $trip->id, 'boat_id' => $trip->boat_id]);

        return redirect()->route('owner.trips.show', $trip)->with('success', __('Trip added successfully.'));
    }

    public function show(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);
        $trip->load(['boat', 'crew.worker']);

        $workers = Worker::query()
            ->where('owner_id', $request->user()->owner_id)
            ->where('is_active', true)
            ->get();

        $ownerWorker = $this->ensureOwnerWorker($request);

        if ($workers->where('id', $ownerWorker->id)->isEmpty()) {
            $workers->push($ownerWorker);
        }

        $boat = $trip->boat;
        $catchLines = TripCatchLine::query()->with('fishType')->where('trip_id', $trip->id)->get();
        $expenses = Expense::query()->with(['category', 'bills.file'])->where('trip_id', $trip->id)->get();
        $fishTypes = FishType::query()->where('is_active', true)
            ->where(function ($query) use ($trip) {
                $query->whereNull('owner_id')->orWhere('owner_id', $trip->owner_id);
            })->orderBy('sort_order')->get();
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)
            ->where(function ($query) use ($trip) {
                $query->whereNull('owner_id')->orWhere('owner_id', $trip->owner_id);
            })->orderBy('sort_order')->get();

        $catchTotal = '0.00';
        foreach ($catchLines as $line) {
            $catchTotal = bcadd($catchTotal, (string) $line->line_total, 2);
        }

        $expenseTotal = '0.00';
        foreach ($expenses as $expense) {
            $expenseTotal = bcadd($expenseTotal, (string) $expense->amount, 2);
        }

        $advances = WorkerAdvance::query()
            ->with('worker')
            ->where('owner_id', $request->user()->owner_id)
            ->where('trip_id', $trip->id)
            ->latest()
            ->get();

        return view('owner.trips.show', compact('trip', 'workers', 'boat', 'catchLines', 'expenses', 'fishTypes', 'expenseCategories', 'catchTotal', 'expenseTotal', 'advances'));
    }

    public function edit(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);
        $boats = Boat::query()->where('owner_id', $request->user()->owner_id)->where('is_active', true)->get();

        return view('owner.trips.form', compact('trip', 'boats'));
    }

    public function update(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);
        $data = $this->validatedTrip($request);

        try {
            $trip->update([
                'boat_id' => $data['boat_id'],
                'departed_at' => $data['departed_at'] ?? null,
                'expected_return_at' => $data['expected_return_at'] ?? null,
                'landed_at' => $data['landed_at'] ?? null,
                'price_date' => $data['price_date'] ?? null,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ]);
        } catch (QueryException $exception) {
            if ($this->isAtSeaConstraint($exception)) {
                return back()->withInput()->withErrors(['status' => __('මෙම බෝට්ටුවට දැනටමත් සමුද්‍රයේ ඇති ගමනක් ඇත.')]);
            }

            throw $exception;
        }

        return redirect()->route('owner.trips.show', $trip)->with('success', __('Trip updated successfully.'));
    }

    public function destroy(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);
        $trip->delete();

        return redirect()->route('owner.trips.index')->with('success', __('Trip deleted successfully.'));
    }

    public function updateStatus(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);

        $data = $request->validate([
            'status' => ['required', 'in:PLANNED,AT_SEA,LANDED,REVIEW'],
        ]);

        try {
            $trip->update($data);
        } catch (QueryException $exception) {
            if ($this->isAtSeaConstraint($exception)) {
                BusinessLog::warning('trip.status_rejected', 'Trip status update rejected', ['trip_id' => $trip->id, 'boat_id' => $trip->boat_id, 'reason' => 'boat already at sea']);

                return back()->withErrors(['status' => __('මෙම බෝට්ටුවට දැනටමත් සමුද්‍රයේ ඇති ගමනක් ඇත.')]);
            }

            throw $exception;
        }

        BusinessLog::info('trip.status_changed', 'Trip status changed successfully', ['trip_id' => $trip->id, 'status' => $trip->status]);

        return back()->with('success', __('Trip status updated successfully.'));
    }

    public function updateCrew(Request $request, Trip $trip)
    {
        $this->authorizeOwner($request, $trip);

        $crewRows = collect($request->input('crew', []))
            ->filter(fn ($entry) => isset($entry['selected']))
            ->values();

        if ($crewRows->isEmpty()) {
            BusinessLog::warning('trip.crew_rejected', 'Trip crew assignment rejected', ['trip_id' => $trip->id, 'reason' => 'no crew selected']);

            return back()->withErrors(['crew' => __('අවම වශයෙන් එක් කම්කරු කෙනෙකු වත් තෝරා ගන්න.')]);
        }

        $workerIds = [];
        foreach ($crewRows as $entry) {
            $validator = Validator::make($entry, [
                'worker_id' => ['required', 'integer'],
                'crew_role' => ['required', 'in:CAPTAIN,CREW'],
                'share_weight' => ['required', 'numeric', 'min:0'],
                'supin_amount' => ['required', 'numeric', 'min:0'],
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $workerIds[] = (int) $entry['worker_id'];
        }

        if (count($workerIds) !== count(array_unique($workerIds))) {
            BusinessLog::warning('trip.crew_rejected', 'Trip crew assignment rejected', ['trip_id' => $trip->id, 'reason' => 'duplicate worker']);

            return back()->withErrors(['crew' => __('එකම කම්කරු කෙනෙක් ගමනයට දෙවරක් එක් කළ නොහැක.')]);
        }

        $captainCount = $crewRows->where('crew_role', 'CAPTAIN')->count();
        if ($captainCount > 1) {
            BusinessLog::warning('trip.crew_rejected', 'Trip crew assignment rejected', ['trip_id' => $trip->id, 'reason' => 'multiple captains']);

            return back()->withErrors(['crew' => __('ගමනයට එක් නායකයෙක් පමණක් තෝරා ගත හැක.')]);
        }

        $allowedWorkerIds = Worker::query()
            ->where('owner_id', $request->user()->owner_id)
            ->pluck('id')
            ->all();

        foreach ($crewRows as $entry) {
            if (! in_array((int) $entry['worker_id'], $allowedWorkerIds, true)) {
                abort(404);
            }
            if ($entry['crew_role'] === 'CREW' && bccomp((string) $entry['supin_amount'], '0', 2) !== 0) {
                return back()->withErrors(['crew' => __('Supin amount can only be set for a captain.')]);
            }
        }

        DB::transaction(function () use ($trip, $crewRows) {
            $trip->crew()->delete();

            foreach ($crewRows as $entry) {
                TripCrew::query()->create([
                    'trip_id' => $trip->id,
                    'worker_id' => $entry['worker_id'],
                    'crew_role' => $entry['crew_role'],
                    'share_weight' => $entry['share_weight'],
                    'supin_amount' => $entry['crew_role'] === 'CAPTAIN' ? $entry['supin_amount'] : 0,
                ]);
            }
        });

        BusinessLog::info('trip.crew_assigned', 'Trip crew assigned successfully', ['trip_id' => $trip->id, 'crew_count' => $crewRows->count()]);

        return back()->with('success', __('Trip crew updated successfully.'));
    }

    private function validatedTrip(Request $request): array
    {
        $ownerId = $request->user()->owner_id;

        return $request->validate([
            'boat_id' => ['required', 'integer', 'exists:boats,id,owner_id,'.$ownerId],
            'departed_at' => ['nullable', 'date'],
            'expected_return_at' => ['nullable', 'date', 'after_or_equal:departed_at'],
            'landed_at' => ['nullable', 'date', 'after_or_equal:departed_at'],
            'price_date' => ['nullable', 'date'],
            'status' => ['required', 'in:PLANNED,AT_SEA,LANDED,REVIEW'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function nextTripNo(int $ownerId): string
    {
        $year = now()->year;

        $numbers = Trip::query()
            ->where('owner_id', $ownerId)
            ->where('trip_no', 'like', "T-{$year}-%")
            ->lockForUpdate()
            ->pluck('trip_no')
            ->map(fn ($number) => (int) substr((string) $number, -4))
            ->filter();

        $next = ($numbers->max() ?? 0) + 1;

        return sprintf('T-%d-%04d', $year, $next);
    }

    private function ensureOwnerWorker(Request $request): Worker
    {
        $user = $request->user();

        if ($user->worker_id) {
            $worker = Worker::query()->find($user->worker_id);
            if ($worker && $worker->owner_id === $user->owner_id) {
                return $worker;
            }
        }

        $worker = Worker::query()->create([
            'owner_id' => $user->owner_id,
            'full_name' => $user->name,
            'phone' => $user->phone,
            'default_role' => 'CREW',
            'is_active' => true,
        ]);

        $user->update(['worker_id' => $worker->id]);

        return $worker;
    }

    private function authorizeOwner(Request $request, Trip $trip): void
    {
        abort_unless($trip->owner_id === $request->user()->owner_id, 404);
    }

    private function isAtSeaConstraint(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'uq_trips_one_at_sea')
            || str_contains($message, 'duplicate entry')
            || str_contains($message, 'unique constraint failed');
    }
}
