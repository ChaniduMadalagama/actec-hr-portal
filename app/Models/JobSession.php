<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobSession extends Model
{
    protected $fillable = [
        'job_id', 'started_by', 'paused_by',
        'start_time',
        'end_time',
        'start_lat',
        'start_lng',
        'end_lat',
        'end_lng',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function job()
    {
        return $this->belongsTo(Job::class);
    }
}
