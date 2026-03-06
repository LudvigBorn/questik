<?php

namespace App\Http\Controllers;

use App\Models\CoinTransaction;
use App\Models\Vow;
use App\Models\VowCheckin;
use Illuminate\Http\Request;

class VowController extends Controller
{
    public function index(Request $request)
    {
        $vows = $request->user()
            ->vows()
            ->with('direction')
            ->orderByRaw("CASE status
                WHEN 'ACTIVE' THEN 1
                WHEN 'WARNING' THEN 2
                WHEN 'GRACE' THEN 3
                WHEN 'DECLINING' THEN 4
                ELSE 5 END")
            ->get()
            ->map(fn($vow) => $this->formatVow($vow, $request->user()->id));

        return response()->json(['vows' => $vows]);
    }

    public function show(Request $request, int $id)
    {
        $vow = $request->user()->vows()->with('direction', 'checkins')->findOrFail($id);
        return response()->json(['vow' => $this->formatVow($vow, $request->user()->id)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'direction_id'  => 'required|exists:directions,id',
            'title'         => 'required|string|max:100',
            'target_days'   => 'required|in:14,28,56,84',
            'window_start'  => 'required|date_format:H:i',
            'window_end'    => 'required|date_format:H:i|after:window_start',
            'reminder_at'   => 'nullable|date_format:H:i',
        ]);

        $vow = $request->user()->vows()->create(array_merge($data, [
            'start_date' => today(),
        ]));

        // Create today's checkin record
        VowCheckin::create([
            'vow_id'         => $vow->id,
            'scheduled_date' => today(),
        ]);

        return response()->json(['vow' => $vow->load('direction')], 201);
    }

    public function checkin(Request $request, int $id)
    {
        $vow = $request->user()->vows()
            ->whereIn('status', ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING'])
            ->findOrFail($id);

        if ($vow->todayCheckin()?->completed_at) {
            return response()->json(['message' => 'Already checked in today'], 422);
        }

        $withinWindow = $vow->isWindowOpen();
        $coins        = $vow->getDailyBonus();

        // Update or create today's checkin
        VowCheckin::updateOrCreate(
            ['vow_id' => $vow->id, 'scheduled_date' => today()],
            ['completed_at' => now(), 'within_window' => $withinWindow, 'coins_earned' => $coins]
        );

        // Reset state
        $vow->consecutive_misses = 0;
        $vow->progress           = $vow->progress + 1;
        $vow->status             = 'ACTIVE';

        // Check completion
        if ($vow->progress >= $vow->target_days) {
            $vow->status       = 'COMPLETED';
            $vow->completed_at = now();
            $vow->save();

            $completionBonus = $vow->getCompletionBonus();
            $request->user()->character->addCoins($coins + $completionBonus);
            CoinTransaction::record($request->user()->id, $coins + $completionBonus, 'VOW_COMPLETE', "Обет выполнен: {$vow->title}", 'vow', $vow->id);

            return response()->json([
                'completed'       => true,
                'coins_earned'    => $coins + $completionBonus,
                'completion_bonus' => $completionBonus,
            ]);
        }

        $vow->save();

        // Schedule tomorrow's checkin record
        VowCheckin::firstOrCreate([
            'vow_id'         => $vow->id,
            'scheduled_date' => today()->addDay(),
        ]);

        $request->user()->character->addCoins($coins);
        CoinTransaction::record($request->user()->id, $coins, 'VOW_DAILY', "Обет: {$vow->title} — день {$vow->progress}", 'vow', $vow->id);

        return response()->json([
            'completed'    => false,
            'coins_earned' => $coins,
            'progress'     => $vow->progress,
            'status'       => $vow->status,
        ]);
    }

    public function abandon(Request $request, int $id)
    {
        $vow = $request->user()->vows()->findOrFail($id);
        $vow->update(['status' => 'ABANDONED']);
        return response()->json(['message' => 'Vow abandoned']);
    }

    public function circleMembers(Request $request, int $id)
    {
        $vow  = $request->user()->vows()->with('direction')->findOrFail($id);
        $user = $request->user();

        $circle = $user->circles()->first();
        if (!$circle) {
            return response()->json(['members' => []]);
        }

        // Find circle members with vows in the same direction
        $memberIds = $circle->members()->pluck('users.id');

        $similarVows = Vow::whereIn('user_id', $memberIds)
            ->where('direction_id', $vow->direction_id)
            ->whereIn('status', ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING'])
            ->with('user.character')
            ->get()
            ->map(fn($v) => [
                'user_name' => $v->user->name,
                'avatar'    => $v->user->character?->avatar ?? 'default',
                'progress'  => $v->progress,
                'status'    => $v->status,
            ]);

        return response()->json(['members' => $similarVows]);
    }

    private function formatVow(Vow $vow, int $userId): array
    {
        return array_merge($vow->toArray(), [
            'can_checkin'     => $vow->isWindowOpen() && $vow->isActive() && !$vow->todayCheckin()?->completed_at,
            'daily_bonus'     => $vow->getDailyBonus(),
            'completion_bonus' => $vow->getCompletionBonus(),
            'percent'         => $vow->target_days > 0
                ? round($vow->progress / $vow->target_days * 100)
                : 0,
        ]);
    }
}
