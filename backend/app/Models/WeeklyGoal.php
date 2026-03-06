<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyGoal extends Model
{
    protected $fillable = ['circle_id', 'week_start', 'target_count', 'completed_count', 'bonus_coins', 'status'];

    protected $casts = [
        'week_start' => 'date',
    ];

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }

    public function increment(int $amount = 1): void
    {
        $this->completed_count += $amount;
        if ($this->completed_count >= $this->target_count && $this->status === 'IN_PROGRESS') {
            $this->status = 'COMPLETED';
            $this->save();
            $this->payBonuses();
        } else {
            $this->save();
        }
    }

    private function payBonuses(): void
    {
        $members = $this->circle->members;
        foreach ($members as $member) {
            $member->character->addCoins($this->bonus_coins);
            CoinTransaction::record(
                $member->id,
                $this->bonus_coins,
                'CIRCLE_GOAL',
                "Круг выполнил недельную цель",
                'weekly_goal',
                $this->id
            );
        }
    }
}
