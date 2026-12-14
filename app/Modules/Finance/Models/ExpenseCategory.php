<?php

namespace App\Modules\Finance\Models;

use App\Modules\Crew\Models\Owner;
use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    protected $table = 'expense_categories';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = ['owner_id', 'code', 'name_si', 'name_en', 'sort_order', 'is_system', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }
}
