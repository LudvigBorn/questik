<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircleQuest extends Model
{
    protected $fillable = [
        'circle_id', 'direction_id', 'generated_from_users',
        'title', 'description', 'tip', 'difficulty', 'type', 'proof_type',
        'aspect_rewards', 'participants', 'completions', 'expires_at',
    ];

    protected $casts = [
        'generated_from_users' => 'array',
        'aspect_rewards'       => 'array',
        'participants'         => 'array',
        'completions'          => 'array',
        'expires_at'           => 'datetime',
    ];

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }

    public function direction()
    {
        return $this->belongsTo(Direction::class);
    }

    public function hasParticipant(int $userId): bool
    {
        return in_array($userId, $this->participants ?? []);
    }

    public function hasCompleted(int $userId): bool
    {
        return in_array($userId, $this->completions ?? []);
    }

    public function addParticipant(int $userId): void
    {
        $participants = $this->participants ?? [];
        if (!in_array($userId, $participants)) {
            $participants[] = $userId;
            $this->participants = $participants;
            $this->save();
        }
    }

    public function addCompletion(int $userId): void
    {
        $completions = $this->completions ?? [];
        if (!in_array($userId, $completions)) {
            $completions[] = $userId;
            $this->completions = $completions;
            $this->save();
        }
    }
}
