<?php

namespace App\Modules\Crew\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Trips\Models\TripCrew;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Worker extends Model
{
    use SoftDeletes;

    protected $table = 'workers';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'owner_id',
        'full_name',
        'nickname',
        'nic_no',
        'phone',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'default_role',
        'joined_on',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => PhoneNumber::normalizePhoneNumber((string) $value),
            set: fn ($value) => PhoneNumber::normalizePhoneNumber((string) $value),
        );
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function documents()
    {
        return $this->hasMany(WorkerDocument::class);
    }

    public function tripAssignments()
    {
        return $this->hasMany(TripCrew::class);
    }

    public function user()
    {
        return $this->hasOne(User::class, 'worker_id');
    }
}
