<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workshop extends Model
{
    protected $fillable = ['name', 'address', 'latitude', 'longitude'];

    public function allocations()
    {
        return $this->hasMany(WorkshopAllocation::class);
    }
}
