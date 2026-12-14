<?php

namespace App\Modules\Finance\Models;

use App\Modules\Crew\Models\Owner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FishType extends Model
{
    use SoftDeletes;

    protected $table = 'fish_types';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = ['owner_id', 'name_si', 'name_en', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function prices()
    {
        return $this->hasMany(FishPrice::class, 'fish_type_id');
    }
}
