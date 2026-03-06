<?php

namespace App\Services;

use App\Models\Direction;
use App\Models\Quest;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class QuestGenerationService
{
    private Client $http;
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->http   = new Client(['timeout' => 30]);
        $this->apiKey = config('services.anthropic.key');
        $this->model  = config('services.anthropic.model', 'claude-haiku-4-5-20251001');
    }

    // Generate a weekly batch of quests for all active directions
    public function generateWeeklyBatch(User $user): void
    {
        $directions = $user->activeDirections()->get();

        foreach ($directions as $direction) {
            $this->generateForDirection($user, $direction, questsCount: 7);
        }
    }

    // Generate quests for a single direction
    public function generateForDirection(User $user, Direction $direction, int $questsCount = 7): void
    {
        $recentTitles = Quest::where('user_id', $user->id)
            ->where('direction_id', $direction->id)
            ->latest()
            ->limit(5)
            ->pluck('title')
            ->toArray();

        $character = $user->character;
        $level     = $character ? $character->level : 1;

        $generated = $this->callClaude($direction, $level, $recentTitles, $questsCount);

        foreach ($generated as $questData) {
            $difficulty = $questData['difficulty'] ?? 'EASY';
            $totalXp    = Quest::$xpByDifficulty[$difficulty] ?? 10;
            $totalCoins = Quest::$coinsByDifficulty[$difficulty] ?? 5;

            Quest::create([
                'user_id'        => $user->id,
                'direction_id'   => $direction->id,
                'title'          => $questData['title'],
                'description'    => $questData['description'],
                'tip'            => $questData['tip'] ?? null,
                'type'           => $questData['type'] ?? 'DAILY',
                'difficulty'     => $difficulty,
                'proof_type'     => $questData['proof_type'] ?? 'CHECKBOX',
                'aspect_rewards' => $direction->calculateRewards($totalXp, $totalCoins),
                'deadline'       => $this->deadlineForDifficulty($difficulty),
                'status'         => 'QUEUED',
                'is_ai_generated' => true,
            ]);
        }
    }

    // Unlock 1-2 queued quests per direction into ACTIVE status
    public function unlockDailyQuests(User $user): void
    {
        $directionIds = $user->activeDirections()->pluck('directions.id');

        foreach ($directionIds as $directionId) {
            $activeCount = Quest::where('user_id', $user->id)
                ->where('direction_id', $directionId)
                ->where('status', 'ACTIVE')
                ->count();

            if ($activeCount < 2) {
                $toUnlock = 2 - $activeCount;
                Quest::where('user_id', $user->id)
                    ->where('direction_id', $directionId)
                    ->where('status', 'QUEUED')
                    ->orderBy('created_at')
                    ->limit($toUnlock)
                    ->update(['status' => 'ACTIVE']);
            }
        }
    }

    // Generate a single replacement quest
    public function generateSingle(User $user, int $directionId): void
    {
        $direction = Direction::findOrFail($directionId);
        $this->generateForDirection($user, $direction, questsCount: 1);

        // Immediately activate it
        $quest = Quest::where('user_id', $user->id)
            ->where('direction_id', $directionId)
            ->where('status', 'QUEUED')
            ->latest()
            ->first();

        $quest?->update(['status' => 'ACTIVE']);
    }

    // Ask Claude to infer aspect weights for a custom direction
    public function inferAspectWeights(string $name, string $description): array
    {
        $prompt = <<<PROMPT
        You are an expert in personal development. Analyze this activity/direction and determine
        how it contributes to 5 life aspects. Return weights that sum to 100.

        Direction: {$name}
        Description: {$description}

        Aspects:
        - mind: intellectual growth, learning, thinking
        - body: physical health, fitness, movement
        - charisma: social skills, communication, relationships
        - will: discipline, habits, mental resilience
        - prosperity: finance, career, productivity

        Return ONLY valid JSON: {"w_mind": 0, "w_body": 0, "w_charisma": 0, "w_will": 0, "w_prosperity": 0}
        All values must be integers 0-100, sum must equal 100.
        PROMPT;

        try {
            $response = $this->request([
                ['role' => 'user', 'content' => $prompt],
            ]);

            $weights = json_decode($response, true);
            if ($weights && array_sum(array_values($weights)) === 100) {
                return $weights;
            }
        } catch (\Throwable $e) {
            Log::error('Claude weight inference failed', ['error' => $e->getMessage()]);
        }

        // Fallback: balanced weights
        return ['w_mind' => 20, 'w_body' => 20, 'w_charisma' => 20, 'w_will' => 20, 'w_prosperity' => 20];
    }

    private function callClaude(Direction $direction, int $userLevel, array $recentTitles, int $count): array
    {
        $recentList = implode(', ', $recentTitles) ?: 'none';
        $season     = $this->currentSeason();

        $prompt = <<<PROMPT
        You are a quest generator for a life gamification app. Generate {$count} specific, actionable quests
        for the direction "{$direction->name}" ({$direction->description}).

        User level: {$userLevel} (1=beginner, 100=expert). Scale difficulty accordingly.
        Season/context: {$season}
        Recent quests to AVOID repeating: {$recentList}

        For each quest provide:
        - title: max 60 chars, specific action
        - description: max 220 chars, clear instruction with measurable goal
        - tip: max 100 chars, motivational hint
        - difficulty: EASY | MEDIUM | HARD | EPIC
        - type: DAILY | WEEKLY | CHALLENGE
        - proof_type: CHECKBOX | PHOTO | TEXT_REPORT | TIMER

        Rules:
        - Be very specific (not "exercise" but "do 20 push-ups without stopping")
        - Mix difficulty levels
        - Make quests achievable but challenging
        - DAILY quests should be completable in 1 day
        - WEEKLY quests take 3-7 days
        - CHALLENGE quests are special one-time challenges

        Return ONLY a valid JSON array: [{"title":"...","description":"...","tip":"...","difficulty":"...","type":"...","proof_type":"..."}]
        PROMPT;

        try {
            $response = $this->request([
                ['role' => 'user', 'content' => $prompt],
            ]);

            $quests = json_decode($response, true);
            if (is_array($quests)) {
                return array_slice($quests, 0, $count);
            }
        } catch (\Throwable $e) {
            Log::error('Claude quest generation failed', [
                'direction' => $direction->name,
                'error'     => $e->getMessage(),
            ]);
        }

        return $this->fallbackQuests($direction->name, $count);
    }

    private function request(array $messages): string
    {
        $response = $this->http->post('https://api.anthropic.com/v1/messages', [
            'headers' => [
                'x-api-key'         => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'json' => [
                'model'      => $this->model,
                'max_tokens' => 2000,
                'messages'   => $messages,
            ],
        ]);

        $body = json_decode($response->getBody()->getContents(), true);
        return $body['content'][0]['text'] ?? '';
    }

    private function deadlineForDifficulty(string $difficulty): \DateTime
    {
        return match ($difficulty) {
            'EASY'  => now()->addDay(),
            'MEDIUM'=> now()->addDays(3),
            'HARD'  => now()->addDays(7),
            'EPIC'  => now()->addDays(14),
            default => now()->addDays(3),
        };
    }

    private function currentSeason(): string
    {
        $month = (int) now()->format('n');
        return match (true) {
            $month >= 3 && $month <= 5  => 'Spring',
            $month >= 6 && $month <= 8  => 'Summer',
            $month >= 9 && $month <= 11 => 'Autumn',
            default                     => 'Winter',
        };
    }

    private function fallbackQuests(string $directionName, int $count): array
    {
        $templates = [
            ['title' => "Посвяти 20 минут {$directionName}", 'description' => 'Выдели время и сосредоточься на выбранном направлении', 'tip' => 'Маленькие шаги ведут к большим результатам', 'difficulty' => 'EASY', 'type' => 'DAILY', 'proof_type' => 'CHECKBOX'],
            ['title' => "Исследуй новый аспект {$directionName}", 'description' => 'Найди и изучи что-то новое по теме своего направления', 'tip' => 'Любопытство — двигатель прогресса', 'difficulty' => 'MEDIUM', 'type' => 'DAILY', 'proof_type' => 'TEXT_REPORT'],
        ];

        return array_slice($templates, 0, $count);
    }
}
