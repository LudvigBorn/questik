<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircleMember extends Model
{
    protected $fillable = ['circle_id', 'user_id', 'role', 'weekly_score', 'last_active_at'];

    protected $casts = [
        'last_active_at' => 'datetime',
    ];

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
