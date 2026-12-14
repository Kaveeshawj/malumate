<?php

namespace App\Modules\Settlements\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Crew\Models\Owner;
use App\Modules\Crew\Models\Worker;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class WorkerAdvance extends Model
{
    protected $table = 'worker_advances';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = ['owner_id', 'worker_id', 'trip_id', 'amount', 'given_on', 'note', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'given_on' => 'date'];
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
