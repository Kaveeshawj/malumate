<?php

namespace App\Modules\Boats\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Boats\Models\Boat;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Support\Logging\BusinessLog;
use Illuminate\Http\Request;

class BoatController extends Controller
{
    public function index(Request $request)
    {
        $boats = Boat::query()
            ->where('owner_id', $request->user()->owner_id)
            ->whereNull('deleted_at')
            ->latest()
            ->paginate(20);

        return view('owner.boats.index', compact('boats'));
    }

    public function create()
    {
        return view('owner.boats.form', ['boat' => new Boat]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['owner_id'] = $request->user()->owner_id;

        $boat = Boat::query()->create($data);
        BusinessLog::info('boat.created', 'Boat created successfully', ['boat_id' => $boat->id]);

        return redirect()->route('owner.boats.index')->with('success', __('Boat added successfully.'));
    }

    public function show(Request $request, Boat $boat)
    {
        $this->authorizeOwner($request, $boat);

        $boatExpenses = Expense::query()->with(['category', 'bills.file'])
            ->where('boat_id', $boat->id)
            ->whereNull('trip_id')
            ->latest()
            ->get();
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)
            ->where(function ($query) use ($request) {
                $query->whereNull('owner_id')->orWhere('owner_id', $request->user()->owner_id);
            })->orderBy('sort_order')->get();

        $expenseTotal = '0.00';
        foreach ($boatExpenses as $expense) {
            $expenseTotal = bcadd($expenseTotal, (string) $expense->amount, 2);
        }

        return view('owner.boats.show', compact('boat', 'boatExpenses', 'expenseCategories', 'expenseTotal'));
    }

    public function edit(Request $request, Boat $boat)
    {
        $this->authorizeOwner($request, $boat);

        return view('owner.boats.form', compact('boat'));
    }

    public function update(Request $request, Boat $boat)
    {
        $this->authorizeOwner($request, $boat);
        $boat->update($this->validatedData($request));
        BusinessLog::info('boat.updated', 'Boat updated successfully', ['boat_id' => $boat->id]);

        return redirect()->route('owner.boats.show', $boat)->with('success', __('Boat updated successfully.'));
    }

    public function destroy(Request $request, Boat $boat)
    {
        $this->authorizeOwner($request, $boat);
        $boat->forceFill(['is_active' => false])->save();
        $boat->delete();
        BusinessLog::info('boat.deleted', 'Boat deleted successfully', ['boat_id' => $boat->id]);

        return redirect()->route('owner.boats.index')->with('success', __('Boat deleted successfully.'));
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'registration_no' => ['nullable', 'string', 'max:50'],
            'boat_type' => ['nullable', 'string', 'max:50'],
            'owner_share_bp' => ['required', 'integer', 'min:0', 'max:10000'],
            'loss_allowance_pool' => ['required', 'numeric', 'min:0'],
            'loss_allowance_in_carryforward' => ['sometimes', 'boolean'],
            'supin_mode' => ['required', 'in:MANUAL,FIXED,PERCENT_OF_DISTRIBUTABLE'],
            'supin_fixed_amount' => ['required', 'numeric', 'min:0'],
            'supin_percent_bp' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['loss_allowance_in_carryforward'] = $request->boolean('loss_allowance_in_carryforward');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function authorizeOwner(Request $request, Boat $boat): void
    {
        abort_unless($boat->owner_id === $request->user()->owner_id, 404);
    }
}
