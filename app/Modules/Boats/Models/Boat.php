<?php

namespace App\Modules\Boats\Models;

use App\Modules\Crew\Models\Owner;
use App\Modules\Finance\Models\Expense;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Boat extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'boats';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'owner_id',
        'name',
        'registration_no',
        'boat_type',
        'owner_share_bp',
        'loss_allowance_pool',
        'loss_allowance_in_carryforward',
        'supin_mode',
        'supin_fixed_amount',
        'supin_percent_bp',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'owner_share_bp' => 'integer',
            'loss_allowance_pool' => 'decimal:2',
            'loss_allowance_in_carryforward' => 'boolean',
            'supin_fixed_amount' => 'decimal:2',
            'supin_percent_bp' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
