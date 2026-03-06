<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Direction;
use App\Models\User;
use App\Models\UserAspect;
use App\Services\QuestGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'          => $user,
            'token'         => $token,
            'is_onboarded'  => false,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Неверный email или пароль.'],
            ]);
        }

        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'         => $user,
            'token'        => $token,
            'is_onboarded' => $user->isOnboarded(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user'         => $request->user(),
            'is_onboarded' => $request->user()->isOnboarded(),
        ]);
    }

    public function completeOnboarding(Request $request, QuestGenerationService $generator)
    {
        $data = $request->validate([
            'character_name'  => 'required|string|max:50',
            'avatar'          => 'nullable|string',
            'direction_ids'   => 'required|array|min:2|max:3',
            'direction_ids.*' => 'exists:directions,id',
        ]);

        $user = $request->user();

        if ($user->isOnboarded()) {
            return response()->json(['message' => 'Already onboarded'], 422);
        }

        // Create character
        $character = Character::create([
            'user_id' => $user->id,
            'name'    => $data['character_name'],
            'avatar'  => $data['avatar'] ?? 'default',
        ]);

        // Initialize all 5 aspects
        $aspects = ['mind', 'body', 'charisma', 'will', 'prosperity'];
        foreach ($aspects as $aspect) {
            UserAspect::create(['user_id' => $user->id, 'aspect' => $aspect]);
        }

        // Attach directions
        foreach ($data['direction_ids'] as $directionId) {
            $user->directions()->attach($directionId, ['is_active' => true]);
        }

        // Generate initial quests in background
        $generator->generateWeeklyBatch($user);

        // Unlock first ACTIVE quests
        $generator->unlockDailyQuests($user);

        return response()->json([
            'character'  => $character,
            'directions' => $user->activeDirections()->get(),
            'message'    => 'Onboarding complete',
        ], 201);
    }
}
