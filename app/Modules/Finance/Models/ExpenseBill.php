<?php

namespace App\Modules\Finance\Models;

use App\Modules\Crew\Models\DocumentFile;
use Illuminate\Database\Eloquent\Model;

class ExpenseBill extends Model
{
    protected $table = 'expense_bills';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = ['expense_id', 'file_id', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function file()
    {
        return $this->belongsTo(DocumentFile::class, 'file_id');
    }
}
