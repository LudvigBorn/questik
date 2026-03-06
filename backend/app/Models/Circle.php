<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Circle extends Model
{
    protected $fillable = ['name', 'invite_code', 'max_members', 'weekly_goal'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($circle) {
            $circle->invite_code = strtoupper(Str::random(8));
        });
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'circle_members')
            ->withPivot('role', 'weekly_score', 'last_active_at')
            ->withTimestamps();
    }

    public function circleMembers()
    {
        return $this->hasMany(CircleMember::class);
    }

    public function quests()
    {
        return $this->hasMany(CircleQuest::class);
    }

    public function activeQuests()
    {
        return $this->quests()->where('expires_at', '>', now());
    }

    public function weeklyGoals()
    {
        return $this->hasMany(WeeklyGoal::class);
    }

    public function currentWeeklyGoal()
    {
        return $this->weeklyGoals()
            ->where('week_start', now()->startOfWeek()->toDateString())
            ->first();
    }

    public function isFull(): bool
    {
        return $this->circleMembers()->count() >= $this->max_members;
    }
}
