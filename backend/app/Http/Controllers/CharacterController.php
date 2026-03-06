<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CharacterController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $character = $user->character;

        if (!$character) {
            return response()->json(['message' => 'Not onboarded'], 404);
        }

        return response()->json([
            'character' => array_merge($character->toArray(), [
                'xp_for_next_level' => $character->getXpForNextLevel(),
            ]),
        ]);
    }

    public function aspects(Request $request)
    {
        $aspects = $request->user()->aspects()
            ->orderBy('aspect')
            ->get()
            ->map(fn($a) => [
                'aspect' => $a->aspect,
                'label'  => \App\Models\UserAspect::labels()[$a->aspect],
                'level'  => $a->level,
                'xp'     => $a->xp,
            ]);

        return response()->json(['aspects' => $aspects]);
    }
}
