<?php

namespace App\Modules\Finance\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Crew\Models\Owner;
use Illuminate\Database\Eloquent\Model;

class FishPrice extends Model
{
    protected $table = 'fish_prices';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = ['owner_id', 'fish_type_id', 'price_date', 'price_per_kg', 'created_by'];

    protected function casts(): array
    {
        return ['price_date' => 'date', 'price_per_kg' => 'decimal:2'];
    }

    public function fishType()
    {
        return $this->belongsTo(FishType::class, 'fish_type_id');
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
