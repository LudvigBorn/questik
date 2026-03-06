<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\CoinTransaction;
use App\Models\Quest;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\Vow;

class AchievementService
{
    public function checkAndAward(User $user): array
    {
        $newlyUnlocked = [];
        $unlockedIds   = $user->achievements()->pluck('achievement_id')->toArray();

        $checks = [
            'first_quest'    => fn() => Quest::where('user_id', $user->id)->where('status', 'COMPLETED')->count() >= 1,
            'quests_10'      => fn() => Quest::where('user_id', $user->id)->where('status', 'COMPLETED')->count() >= 10,
            'quests_50'      => fn() => Quest::where('user_id', $user->id)->where('status', 'COMPLETED')->count() >= 50,
            'quests_100'     => fn() => Quest::where('user_id', $user->id)->where('status', 'COMPLETED')->count() >= 100,
            'first_vow'      => fn() => Vow::where('user_id', $user->id)->count() >= 1,
            'vow_week'       => fn() => Vow::where('user_id', $user->id)->where('progress', '>=', 7)->exists(),
            'vow_month'      => fn() => Vow::where('user_id', $user->id)->where('progress', '>=', 30)->exists(),
            'vow_complete'   => fn() => Vow::where('user_id', $user->id)->where('status', 'COMPLETED')->exists(),
            'coins_1000'     => fn() => $user->character?->coins >= 1000,
            'joined_circle'  => fn() => $user->circles()->count() > 0,
        ];

        foreach ($checks as $key => $check) {
            $achievement = Achievement::where('key', $key)->first();
            if (!$achievement) continue;
            if (in_array($achievement->id, $unlockedIds)) continue;

            if ($check()) {
                $user->achievements()->attach($achievement->id, ['unlocked_at' => now()]);
                $user->character?->addCoins($achievement->reward_coins);
                CoinTransaction::record(
                    $user->id,
                    $achievement->reward_coins,
                    'ACHIEVEMENT',
                    "Достижение: {$achievement->title}",
                    'achievement',
                    $achievement->id
                );
                $newlyUnlocked[] = $achievement;
            }
        }

        return $newlyUnlocked;
    }
}
