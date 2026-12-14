<?php

namespace App\Modules\Auth\Models;

use App\Modules\Crew\Models\Owner;
use App\Modules\Crew\Models\Worker;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id';

    protected $fillable = [
        'owner_id',
        'worker_id',
        'name',
        'role',
        'phone',
        'password',
        'locale',
        'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    public function isOwner(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }

    public function isWorker(): bool
    {
        return $this->role === 'worker';
    }
}
