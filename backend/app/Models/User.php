<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    public function character()
    {
        return $this->hasOne(Character::class);
    }

    public function directions()
    {
        return $this->belongsToMany(Direction::class, 'user_directions')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function activeDirections()
    {
        return $this->belongsToMany(Direction::class, 'user_directions')
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    public function aspects()
    {
        return $this->hasMany(UserAspect::class);
    }

    public function quests()
    {
        return $this->hasMany(Quest::class);
    }

    public function vows()
    {
        return $this->hasMany(Vow::class);
    }

    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    public function circleMembers()
    {
        return $this->hasMany(CircleMember::class);
    }

    public function circles()
    {
        return $this->belongsToMany(Circle::class, 'circle_members')
            ->withPivot('role', 'weekly_score', 'last_active_at')
            ->withTimestamps();
    }

    public function transactions()
    {
        return $this->hasMany(CoinTransaction::class);
    }

    public function isOnboarded(): bool
    {
        return $this->character()->exists();
    }
}
