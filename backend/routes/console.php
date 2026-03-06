<?php

use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\Vow;
use App\Models\VowCheckin;
use App\Models\WeeklyGoal;
use App\Services\QuestGenerationService;
use Illuminate\Support\Facades\Schedule;

// 1. Vow state machine — every night at 00:05
Schedule::call(function () {
    $activeVows = Vow::whereIn('status', ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING'])->get();

    foreach ($activeVows as $vow) {
        $todayCheckin = VowCheckin::where('vow_id', $vow->id)
            ->where('scheduled_date', today()->subDay()) // yesterday was today's check
            ->first();

        // If yesterday has no completed checkin — it's a miss
        if (!$todayCheckin || !$todayCheckin->completed_at) {
            $vow->consecutive_misses++;

            if ($vow->consecutive_misses === 1) {
                $vow->status = 'WARNING';
            } elseif ($vow->consecutive_misses === 2) {
                $vow->status = 'GRACE';
            } else {
                // 3+ misses — progress decays
                $vow->status   = 'DECLINING';
                $vow->progress = max(0, $vow->progress - 1);
            }

            $vow->save();
        }

        // Create tomorrow's checkin placeholder
        VowCheckin::firstOrCreate([
            'vow_id'         => $vow->id,
            'scheduled_date' => today(),
        ]);
    }
})->dailyAt('00:05')->name('vow:state-machine');

// 2. Unlock queued quests — every morning at 07:00
Schedule::call(function () {
    $generator = app(QuestGenerationService::class);
    $users     = User::has('character')->get();

    foreach ($users as $user) {
        $generator->unlockDailyQuests($user);
    }
})->dailyAt('07:00')->name('quests:unlock-daily');

// 3. Generate weekly batches — every Sunday at 22:00
Schedule::call(function () {
    $generator = app(QuestGenerationService::class);
    $users     = User::has('character')->get();

    foreach ($users as $user) {
        $generator->generateWeeklyBatch($user);
    }
})->weeklyOn(0, '22:00')->name('quests:generate-weekly');

// 4. Evaluate weekly circle goals — every Sunday at 23:55
Schedule::call(function () {
    WeeklyGoal::where('status', 'IN_PROGRESS')
        ->where('week_start', '<', now()->startOfWeek())
        ->update(['status' => 'FAILED']);
})->weeklyOn(0, '23:55')->name('circles:evaluate-goals');

// 5. Daily login bonus — every midnight
Schedule::call(function () {
    // Only award to users active in last 30 days
    $users = User::has('character')
        ->where('updated_at', '>=', now()->subDays(30))
        ->get();

    foreach ($users as $user) {
        $alreadyGiven = CoinTransaction::where('user_id', $user->id)
            ->where('type', 'LOGIN')
            ->whereDate('created_at', today())
            ->exists();

        if (!$alreadyGiven) {
            $user->character->addCoins(5);
            CoinTransaction::record($user->id, 5, 'LOGIN', 'Ежедневный вход');
        }
    }
})->dailyAt('00:01')->name('users:daily-login-bonus');
