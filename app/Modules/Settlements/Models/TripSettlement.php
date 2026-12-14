<?php

namespace App\Modules\Settlements\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Owner;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class TripSettlement extends Model
{
    protected $table = 'trip_settlements';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'owner_id', 'boat_id', 'trip_id', 'status', 'gross_income', 'total_expenses',
        'trip_result', 'loss_recovered', 'distributable_profit', 'trip_loss', 'owner_share_bp',
        'owner_share', 'crew_pool', 'supin_total', 'loss_allowance_total', 'owner_net_share',
        'crew_count', 'inputs_hash', 'finalized_by', 'finalized_at', 'voided_by', 'voided_at', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'gross_income' => 'decimal:2', 'total_expenses' => 'decimal:2',
            'trip_result' => 'decimal:2', 'loss_recovered' => 'decimal:2',
            'distributable_profit' => 'decimal:2', 'trip_loss' => 'decimal:2',
            'owner_share' => 'decimal:2', 'crew_pool' => 'decimal:2',
            'supin_total' => 'decimal:2', 'loss_allowance_total' => 'decimal:2',
            'owner_net_share' => 'decimal:2', 'active_key' => 'integer', 'finalized_at' => 'datetime', 'voided_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function boat()
    {
        return $this->belongsTo(Boat::class, 'boat_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function finalizer()
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function lines()
    {
        return $this->hasMany(SettlementLine::class, 'settlement_id');
    }
}
