<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Services\QuestGenerationService;
use Illuminate\Http\Request;

class DirectionController extends Controller
{
    public function index()
    {
        $directions = Direction::where('is_custom', false)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return response()->json(['directions' => $directions]);
    }

    public function my(Request $request)
    {
        $directions = $request->user()->directions()
            ->withPivot('is_active')
            ->get()
            ->map(fn($d) => array_merge($d->toArray(), ['is_active' => (bool) $d->pivot->is_active]));

        return response()->json(['directions' => $directions]);
    }

    public function store(Request $request, QuestGenerationService $generator)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:80',
            'description' => 'nullable|string|max:300',
            'category'    => 'required|in:physical,mental,creative,social,professional',
        ]);

        $user = $request->user();
        $activeCount = $user->activeDirections()->count();

        if ($activeCount >= 3) {
            return response()->json(['message' => 'Maximum 3 active directions'], 422);
        }

        // Use AI to determine aspect weights
        $weights = $generator->inferAspectWeights($data['name'], $data['description'] ?? '');

        $direction = Direction::create(array_merge($data, $weights, ['is_custom' => true]));
        $user->directions()->attach($direction->id, ['is_active' => true]);

        // Queue generation for this new direction
        $generator->generateForDirection($user, $direction);

        return response()->json(['direction' => $direction], 201);
    }

    public function toggle(Request $request, int $id)
    {
        $user = $request->user();
        $pivot = $user->directions()->where('direction_id', $id)->first();

        if (!$pivot) {
            return response()->json(['message' => 'Direction not found'], 404);
        }

        $isActive = (bool) $pivot->pivot->is_active;

        if (!$isActive) {
            $activeCount = $user->activeDirections()->count();
            if ($activeCount >= 3) {
                return response()->json(['message' => 'Maximum 3 active directions'], 422);
            }
        }

        $user->directions()->updateExistingPivot($id, ['is_active' => !$isActive]);

        return response()->json(['is_active' => !$isActive]);
    }
}
