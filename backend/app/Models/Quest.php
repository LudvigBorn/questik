<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quest extends Model
{
    protected $fillable = [
        'user_id', 'direction_id', 'circle_id', 'title', 'description', 'tip',
        'type', 'difficulty', 'proof_type', 'aspect_rewards',
        'deadline', 'status', 'is_ai_generated', 'proof_data', 'completed_at',
    ];

    protected $casts = [
        'aspect_rewards'  => 'array',
        'proof_data'      => 'array',
        'deadline'        => 'datetime',
        'completed_at'    => 'datetime',
        'is_ai_generated' => 'boolean',
    ];

    public static array $xpByDifficulty = [
        'EASY'   => 10,
        'MEDIUM' => 25,
        'HARD'   => 60,
        'EPIC'   => 150,
    ];

    public static array $coinsByDifficulty = [
        'EASY'   => 5,
        'MEDIUM' => 15,
        'HARD'   => 35,
        'EPIC'   => 100,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function direction()
    {
        return $this->belongsTo(Direction::class);
    }

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }
}
