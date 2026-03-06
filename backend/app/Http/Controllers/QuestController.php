<?php

namespace App\Http\Controllers;

use App\Models\CoinTransaction;
use App\Models\Quest;
use App\Models\UserAspect;
use App\Services\AchievementService;
use App\Services\QuestGenerationService;
use Illuminate\Http\Request;

class QuestController extends Controller
{
    public function active(Request $request)
    {
        $quests = $request->user()
            ->quests()
            ->where('status', 'ACTIVE')
            ->with('direction')
            ->orderBy('deadline')
            ->get();

        return response()->json(['quests' => $quests]);
    }

    public function generate(Request $request, QuestGenerationService $generator)
    {
        $user = $request->user();
        $generator->generateWeeklyBatch($user);
        $generator->unlockDailyQuests($user);

        return response()->json(['message' => 'Quests generated']);
    }

    public function complete(Request $request, int $id, AchievementService $achievements)
    {
        $quest = $request->user()->quests()->where('id', $id)->where('status', 'ACTIVE')->firstOrFail();

        $data = $request->validate([
            'proof_type' => 'required|in:CHECKBOX,PHOTO,TEXT_REPORT,TIMER',
            'proof_data' => 'nullable|array',
        ]);

        $quest->update([
            'status'       => 'COMPLETED',
            'proof_data'   => $data['proof_data'] ?? [],
            'completed_at' => now(),
        ]);

        $user      = $request->user();
        $character = $user->character;

        // Distribute XP and coins by aspect rewards
        $totalCoins = 0;
        $totalXp    = 0;

        foreach ($quest->aspect_rewards as $reward) {
            $aspect = UserAspect::where('user_id', $user->id)
                ->where('aspect', $reward['aspect'])
                ->first();

            if ($aspect) {
                $aspect->addXp($reward['xp']);
            }
            $totalXp    += $reward['xp'];
            $totalCoins += $reward['coins'];
        }

        $character->addXp($totalXp);
        $character->addCoins($totalCoins);

        CoinTransaction::record($user->id, $totalCoins, 'QUEST', "Квест выполнен: {$quest->title}", 'quest', $quest->id);

        // Check achievements
        $newAchievements = $achievements->checkAndAward($user);

        // Unlock next queued quest for this direction
        $next = $user->quests()
            ->where('direction_id', $quest->direction_id)
            ->where('status', 'QUEUED')
            ->orderBy('created_at')
            ->first();

        if ($next) {
            $next->update(['status' => 'ACTIVE']);
        }

        return response()->json([
            'earned_xp'        => $totalXp,
            'earned_coins'     => $totalCoins,
            'new_achievements' => $newAchievements,
            'character'        => $character->fresh(),
        ]);
    }

    public function reroll(Request $request, int $id, QuestGenerationService $generator)
    {
        $quest = $request->user()->quests()->where('id', $id)->where('status', 'ACTIVE')->firstOrFail();
        $user  = $request->user();

        $rerollCost = 25;
        if (!$user->character->spendCoins($rerollCost)) {
            return response()->json(['message' => 'Not enough coins'], 422);
        }

        CoinTransaction::record($user->id, -$rerollCost, 'SHOP', "Reroll квеста", 'quest', $quest->id);

        $quest->delete();
        $generator->generateSingle($user, $quest->direction_id);

        $newQuest = $user->quests()
            ->where('direction_id', $quest->direction_id)
            ->where('status', 'ACTIVE')
            ->latest()
            ->first();

        return response()->json(['quest' => $newQuest]);
    }
}
