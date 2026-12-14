<?php

namespace App\Modules\Settlements\Models;

use Illuminate\Database\Eloquent\Model;

class AdvanceRecovery extends Model
{
    protected $table = 'advance_recoveries';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = ['advance_id', 'settlement_line_id', 'amount', 'created_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function advance()
    {
        return $this->belongsTo(WorkerAdvance::class, 'advance_id');
    }

    public function settlementLine()
    {
        return $this->belongsTo(SettlementLine::class, 'settlement_line_id');
    }
}
