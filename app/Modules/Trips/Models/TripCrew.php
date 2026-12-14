<?php

namespace App\Modules\Trips\Models;

use App\Modules\Crew\Models\Worker;
use Illuminate\Database\Eloquent\Model;

class TripCrew extends Model
{
    protected $table = 'trip_crew';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'trip_id',
        'worker_id',
        'crew_role',
        'share_weight',
        'supin_amount',
    ];

    protected function casts(): array
    {
        return [
            'share_weight' => 'decimal:2',
            'supin_amount' => 'decimal:2',
        ];
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }
}
