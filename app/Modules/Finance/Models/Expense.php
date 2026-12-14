<?php

namespace App\Modules\Finance\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Owner;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $table = 'expenses';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'owner_id', 'boat_id', 'trip_id', 'category_id', 'amount', 'quantity',
        'unit', 'expense_date', 'vendor', 'description', 'no_bill_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'quantity' => 'decimal:3', 'expense_date' => 'date'];
    }

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function boat()
    {
        return $this->belongsTo(Boat::class, 'boat_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bills()
    {
        return $this->hasMany(ExpenseBill::class);
    }
}
