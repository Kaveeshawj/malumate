<?php

namespace App\Modules\Settlements\Models;

use App\Modules\Crew\Models\Worker;
use Illuminate\Database\Eloquent\Model;

class SettlementLine extends Model
{
    protected $table = 'settlement_lines';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'settlement_id', 'worker_id', 'worker_name_snapshot', 'crew_role', 'share_weight',
        'gross_share', 'supin_amount', 'loss_allowance', 'advance_deducted', 'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'share_weight' => 'decimal:2', 'gross_share' => 'decimal:2',
            'supin_amount' => 'decimal:2', 'loss_allowance' => 'decimal:2',
            'advance_deducted' => 'decimal:2', 'net_payable' => 'decimal:2',
        ];
    }

    public function settlement()
    {
        return $this->belongsTo(TripSettlement::class, 'settlement_id');
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    public function recoveries()
    {
        return $this->hasMany(AdvanceRecovery::class, 'settlement_line_id');
    }
}
