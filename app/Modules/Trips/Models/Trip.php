<?php

namespace App\Modules\Trips\Models;

use App\Modules\Boats\Models\Boat;
use App\Modules\Crew\Models\Owner;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\TripCatchLine;
use App\Modules\Settlements\Models\TripSettlement;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    protected $table = 'trips';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'owner_id',
        'boat_id',
        'trip_no',
        'departed_at',
        'expected_return_at',
        'landed_at',
        'price_date',
        'status',
        'notes',
        'created_by',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'departed_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'landed_at' => 'datetime',
            'price_date' => 'date',
            'settled_at' => 'datetime',
        ];
    }

    public function boat()
    {
        return $this->belongsTo(Boat::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function crew()
    {
        return $this->hasMany(TripCrew::class);
    }

    public function catchLines()
    {
        return $this->hasMany(TripCatchLine::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function settlement()
    {
        return $this->hasOne(TripSettlement::class, 'trip_id');
    }
}
