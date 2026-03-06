<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vow extends Model
{
    protected $fillable = [
        'user_id', 'direction_id', 'title', 'target_days', 'progress',
        'window_start', 'window_end', 'reminder_at',
        'consecutive_misses', 'status', 'daily_bonus_coins', 'start_date', 'completed_at',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function direction()
    {
        return $this->belongsTo(Direction::class);
    }

    public function checkins()
    {
        return $this->hasMany(VowCheckin::class);
    }

    public function todayCheckin()
    {
        return $this->checkins()->where('scheduled_date', today())->first();
    }

    public function isWindowOpen(): bool
    {
        $now = now()->format('H:i:s');
        return $now >= $this->window_start && $now <= $this->window_end;
    }

    public function getDailyBonus(): int
    {
        // Bonus scales with consecutive progress (not consecutive_misses)
        if ($this->progress >= 28) return 20;
        if ($this->progress >= 14) return 12;
        if ($this->progress >= 7)  return 8;
        return 5;
    }

    public function getCompletionBonus(): int
    {
        return $this->target_days * 10;
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING']);
    }
}
