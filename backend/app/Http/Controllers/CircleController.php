<?php

namespace App\Http\Controllers;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\CircleQuest;
use App\Models\CoinTransaction;
use App\Models\UserAspect;
use App\Models\WeeklyGoal;
use App\Services\AchievementService;
use Illuminate\Http\Request;

class CircleController extends Controller
{
    public function show(Request $request)
    {
        $circle = $request->user()->circles()->with('circleMembers.user.character')->first();

        if (!$circle) {
            return response()->json(['circle' => null]);
        }

        $weeklyGoal = $circle->currentWeeklyGoal();
        $members    = $circle->circleMembers->map(fn($m) => [
            'user_id'       => $m->user_id,
            'name'          => $m->user->name,
            'avatar'        => $m->user->character?->avatar ?? 'default',
            'level'         => $m->user->character?->level ?? 1,
            'role'          => $m->role,
            'weekly_score'  => $m->weekly_score,
            'last_active'   => $m->last_active_at,
            'is_online'     => $m->last_active_at && $m->last_active_at->diffInMinutes(now()) < 15,
        ]);

        return response()->json([
            'circle'       => $circle,
            'members'      => $members,
            'weekly_goal'  => $weeklyGoal,
        ]);
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:80',
            'max_members' => 'nullable|integer|min:4|max:8',
            'weekly_goal' => 'nullable|integer|min:5|max:50',
        ]);

        if ($request->user()->circles()->count() > 0) {
            return response()->json(['message' => 'Already in a circle'], 422);
        }

        $circle = Circle::create($data);
        CircleMember::create([
            'circle_id'      => $circle->id,
            'user_id'        => $request->user()->id,
            'role'           => 'LEADER',
            'last_active_at' => now(),
        ]);

        // Create weekly goal for this week
        WeeklyGoal::create([
            'circle_id'      => $circle->id,
            'week_start'     => now()->startOfWeek()->toDateString(),
            'target_count'   => $circle->weekly_goal,
        ]);

        return response()->json(['circle' => $circle], 201);
    }

    public function join(Request $request)
    {
        $data = $request->validate([
            'invite_code' => 'required|string|size:8',
        ]);

        if ($request->user()->circles()->count() > 0) {
            return response()->json(['message' => 'Already in a circle'], 422);
        }

        $circle = Circle::where('invite_code', strtoupper($data['invite_code']))->first();
        if (!$circle) {
            return response()->json(['message' => 'Circle not found'], 404);
        }

        if ($circle->isFull()) {
            return response()->json(['message' => 'Circle is full'], 422);
        }

        CircleMember::create([
            'circle_id'      => $circle->id,
            'user_id'        => $request->user()->id,
            'role'           => 'MEMBER',
            'last_active_at' => now(),
        ]);

        return response()->json(['circle' => $circle]);
    }

    public function quests(Request $request)
    {
        $user   = $request->user();
        $circle = $user->circles()->first();

        if (!$circle) {
            return response()->json(['quests' => []]);
        }

        $quests = $circle->activeQuests()
            ->with('direction')
            ->orderBy('difficulty')
            ->get()
            ->map(fn($q) => array_merge($q->toArray(), [
                'has_joined'    => $q->hasParticipant($user->id),
                'has_completed' => $q->hasCompleted($user->id),
                'participant_count' => count($q->participants ?? []),
            ]));

        return response()->json(['quests' => $quests]);
    }

    public function joinQuest(Request $request, int $id)
    {
        $user   = $request->user();
        $circle = $user->circles()->first();

        if (!$circle) {
            return response()->json(['message' => 'Not in a circle'], 422);
        }

        $quest = $circle->activeQuests()->findOrFail($id);
        $quest->addParticipant($user->id);

        // Update last active
        CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->update(['last_active_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function completeQuest(Request $request, int $id, AchievementService $achievements)
    {
        $user   = $request->user();
        $circle = $user->circles()->first();

        if (!$circle) {
            return response()->json(['message' => 'Not in a circle'], 422);
        }

        $quest = $circle->activeQuests()->findOrFail($id);

        if ($quest->hasCompleted($user->id)) {
            return response()->json(['message' => 'Already completed'], 422);
        }

        $quest->addParticipant($user->id);
        $quest->addCompletion($user->id);

        // Award rewards
        $totalCoins = 0;
        $totalXp    = 0;

        foreach ($quest->aspect_rewards as $reward) {
            $aspect = UserAspect::where('user_id', $user->id)->where('aspect', $reward['aspect'])->first();
            $aspect?->addXp($reward['xp']);
            $totalXp    += $reward['xp'];
            $totalCoins += $reward['coins'];
        }

        $user->character->addXp($totalXp);
        $user->character->addCoins($totalCoins);
        CoinTransaction::record($user->id, $totalCoins, 'QUEST', "Квест круга: {$quest->title}", 'circle_quest', $quest->id);

        // Update weekly score
        CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->update([
                'weekly_score'   => \DB::raw('weekly_score + 1'),
                'last_active_at' => now(),
            ]);

        // Update weekly goal
        $goal = $circle->currentWeeklyGoal();
        $goal?->increment();

        $newAchievements = $achievements->checkAndAward($user);

        return response()->json([
            'earned_xp'        => $totalXp,
            'earned_coins'     => $totalCoins,
            'new_achievements' => $newAchievements,
        ]);
    }

    public function activity(Request $request)
    {
        $user   = $request->user();
        $circle = $user->circles()->with('members')->first();

        if (!$circle) {
            return response()->json(['activity' => []]);
        }

        // Recent circle quest completions
        $memberIds = $circle->members->pluck('id');

        $activity = CoinTransaction::whereIn('user_id', $memberIds)
            ->whereIn('type', ['QUEST', 'VOW_COMPLETE', 'VOW_DAILY'])
            ->with('user.character')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn($t) => [
                'user_name'   => $t->user->name,
                'avatar'      => $t->user->character?->avatar ?? 'default',
                'description' => $t->description,
                'coins'       => $t->amount,
                'time'        => $t->created_at->diffForHumans(),
            ]);

        return response()->json(['activity' => $activity]);
    }
}
