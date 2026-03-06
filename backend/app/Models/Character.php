<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Character extends Model
{
    protected $fillable = ['user_id', 'name', 'avatar', 'level', 'total_xp', 'coins'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function addXp(int $amount): void
    {
        $this->total_xp += $amount;
        $this->level = $this->calculateLevel($this->total_xp);
        $this->save();
    }

    public function addCoins(int $amount): void
    {
        $this->coins += $amount;
        $this->save();
    }

    public function spendCoins(int $amount): bool
    {
        if ($this->coins < $amount) {
            return false;
        }
        $this->coins -= $amount;
        $this->save();
        return true;
    }

    private function calculateLevel(int $xp): int
    {
        // level threshold = 100 * level^1.5
        $level = 1;
        while (true) {
            $threshold = (int) (100 * pow($level, 1.5));
            if ($xp < $threshold) {
                break;
            }
            $level++;
            if ($level >= 100) break;
        }
        return $level;
    }

    public function getXpForNextLevel(): int
    {
        return (int) (100 * pow($this->level, 1.5));
    }
}
