<?php

namespace App\Modules\Crew\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boats\Models\Boat;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class Owner extends Model
{
    protected $table = 'owners';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'business_name',
        'contact_name',
        'phone',
        'default_locale',
    ];

    protected function casts(): array
    {
        return ['default_locale' => 'string'];
    }

    public function boats()
    {
        return $this->hasMany(Boat::class);
    }

    public function workers()
    {
        return $this->hasMany(Worker::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function users()
    {
        return $this->hasMany(User::class, 'owner_id');
    }
}
