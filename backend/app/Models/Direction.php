<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Direction extends Model
{
    protected $fillable = [
        'name', 'icon', 'description', 'category', 'is_custom',
        'w_mind', 'w_body', 'w_charisma', 'w_will', 'w_prosperity',
    ];

    protected $casts = [
        'is_custom' => 'boolean',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_directions')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function quests()
    {
        return $this->hasMany(Quest::class);
    }

    public function vows()
    {
        return $this->hasMany(Vow::class);
    }

    // Returns aspect rewards array based on weights for given total xp/coins
    public function calculateRewards(int $totalXp, int $totalCoins): array
    {
        $weights = [
            'mind'       => $this->w_mind,
            'body'       => $this->w_body,
            'charisma'   => $this->w_charisma,
            'will'       => $this->w_will,
            'prosperity' => $this->w_prosperity,
        ];

        $rewards = [];
        foreach ($weights as $aspect => $weight) {
            if ($weight > 0) {
                $rewards[] = [
                    'aspect' => $aspect,
                    'xp'     => (int) round($totalXp * $weight / 100),
                    'coins'  => (int) round($totalCoins * $weight / 100),
                ];
            }
        }
        return $rewards;
    }
}
