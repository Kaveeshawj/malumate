<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\DocumentFile;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseBill;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Trips\Models\Trip;
use App\Support\Logging\BusinessLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpenseController
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'boat_id' => ['required', 'integer'],
            'trip_id' => ['nullable', 'integer'],
            'category_id' => ['required', 'integer'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'quantity' => ['nullable', 'regex:/^\d+(\.\d{1,3})?$/'],
            'unit' => ['nullable', 'string', 'max:20'],
            'expense_date' => ['required', 'date'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'no_bill_reason' => ['nullable', 'string', 'max:255'],
            'bill' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $ownerId = $request->user()->owner_id;

        $boat = Boat::query()->where('owner_id', $ownerId)->findOrFail($data['boat_id']);
        $category = ExpenseCategory::query()
            ->where('is_active', true)
            ->where(function ($query) use ($ownerId) {
                $query->whereNull('owner_id')->orWhere('owner_id', $ownerId);
            })
            ->findOrFail($data['category_id']);

        if (! empty($data['trip_id'])) {
            $trip = Trip::query()->where('owner_id', $ownerId)->findOrFail($data['trip_id']);
            abort_unless($trip->boat_id === $boat->id, 404);
        }

        $expense = null;
        DB::transaction(function () use ($request, $data, $ownerId, $boat, $category, &$expense) {
            $expense = Expense::query()->create([
                'owner_id' => $ownerId,
                'boat_id' => $boat->id,
                'trip_id' => $data['trip_id'] ?? null,
                'category_id' => $category->id,
                'amount' => $data['amount'],
                'quantity' => $data['quantity'] ?? null,
                'unit' => $data['unit'] ?? null,
                'expense_date' => $data['expense_date'],
                'vendor' => $data['vendor'] ?? null,
                'description' => $data['description'] ?? null,
                'no_bill_reason' => $data['no_bill_reason'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            if ($request->hasFile('bill')) {
                $uploaded = $request->file('bill');
                $storedPath = $uploaded->store('documents', 'local');
                $contents = Storage::disk('local')->get($storedPath);

                $file = DocumentFile::query()->create([
                    'owner_id' => $ownerId,
                    'stored_path' => $storedPath,
                    'original_name' => $uploaded->getClientOriginalName(),
                    'mime_type' => $uploaded->getClientMimeType(),
                    'size_bytes' => $uploaded->getSize(),
                    'sha256' => hash('sha256', $contents),
                    'uploaded_by' => $request->user()->id,
                    'created_at' => now(),
                ]);

                $bill = ExpenseBill::query()->create([
                    'expense_id' => $expense->id,
                    'file_id' => $file->id,
                    'created_at' => now(),
                ]);
                BusinessLog::info('bill.uploaded', 'Bill uploaded successfully', ['bill_id' => $bill->id, 'expense_id' => $expense->id]);
            }
        });

        BusinessLog::info('expense.recorded', 'Expense recorded successfully', ['expense_id' => $expense->id, 'trip_id' => $expense->trip_id, 'boat_id' => $expense->boat_id]);

        if (! empty($data['trip_id'])) {
            return redirect()->route('owner.trips.show', $data['trip_id'])->with('success', __('Expense added successfully.'));
        }

        return redirect()->route('owner.boats.show', $boat)->with('success', __('Expense added successfully.'));
    }
}
