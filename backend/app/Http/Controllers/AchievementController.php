<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function index(Request $request)
    {
        $unlocked = $request->user()->achievements()->pluck('achievement_id')->toArray();

        $achievements = Achievement::all()->map(fn($a) => array_merge($a->toArray(), [
            'is_unlocked' => in_array($a->id, $unlocked),
        ]));

        return response()->json(['achievements' => $achievements]);
    }

    public function unlocked(Request $request)
    {
        $achievements = $request->user()->achievements()
            ->withPivot('unlocked_at')
            ->orderByPivot('unlocked_at', 'desc')
            ->get();

        return response()->json(['achievements' => $achievements]);
    }
}
