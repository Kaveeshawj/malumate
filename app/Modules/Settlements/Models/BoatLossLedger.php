<?php

namespace App\Modules\Settlements\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Owner;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class BoatLossLedger extends Model
{
    protected $table = 'boat_loss_ledger';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = ['owner_id', 'boat_id', 'trip_id', 'settlement_id', 'entry_type', 'amount', 'note', 'created_by', 'created_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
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

    public function settlement()
    {
        return $this->belongsTo(TripSettlement::class, 'settlement_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
