<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $fillable = ['name', 'description'];

    public function members()
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->withPivot('is_leader')
            ->withTimestamps();
    }

    public function leader()
    {
        return $this->members()->wherePivot('is_leader', true)->first();
    }

    public function jobs()
    {
        return $this->hasMany(Job::class);
    }
}
