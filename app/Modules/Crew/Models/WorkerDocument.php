<?php

namespace App\Modules\Crew\Models;

use Illuminate\Database\Eloquent\Model;

class WorkerDocument extends Model
{
    protected $table = 'worker_documents';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = ['worker_id', 'file_id', 'doc_type', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }

    public function file()
    {
        return $this->belongsTo(DocumentFile::class, 'file_id');
    }
}
