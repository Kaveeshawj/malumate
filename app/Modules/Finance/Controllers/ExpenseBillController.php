<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Models\ExpenseBill;
use App\Support\Logging\BusinessLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ExpenseBillController
{
    public function download(ExpenseBill $bill)
    {
        Gate::authorize('download-expense-bill', $bill);
        $bill->loadMissing('file');

        abort_unless($bill->file && Storage::disk('local')->exists($bill->file->stored_path), 404);
        BusinessLog::info('bill.download_allowed', 'Bill download allowed', ['bill_id' => $bill->id, 'expense_id' => $bill->expense_id]);

        return Storage::disk('local')->download(
            $bill->file->stored_path,
            $bill->file->original_name,
            ['Content-Type' => $bill->file->mime_type]
        );
    }
}
