<?php

namespace App\Modules\Crew\Models;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentFile extends Model
{
    protected $table = 'files';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'owner_id',
        'stored_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sha256',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
