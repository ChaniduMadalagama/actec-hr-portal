<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPhoto extends Model
{
    protected $fillable = [
        'job_id',
        'uploaded_by',
        'photo_path',
    ];

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
