<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkshopAllocation extends Model
{
    protected $fillable = ['workshop_id', 'user_id', 'start_date', 'end_date'];

    public function workshop()
    {
        return $this->belongsTo(Workshop::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
