<?php

namespace App\Modules\Finance\Models;

use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Model;

class TripCatchLine extends Model
{
    protected $table = 'trip_catch_lines';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'trip_id', 'fish_type_id', 'price_date', 'weight_kg',
        'price_per_kg', 'price_overridden', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'price_date' => 'date',
            'weight_kg' => 'decimal:3',
            'price_per_kg' => 'decimal:2',
            'line_total' => 'decimal:2',
            'price_overridden' => 'boolean',
        ];
    }

    public function fishType()
    {
        return $this->belongsTo(FishType::class, 'fish_type_id');
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }
}
