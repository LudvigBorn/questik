# Questik — Product Architecture & Development Guide

This file is the single source of truth for the Questik project.
Every Claude Code session must read this file before doing anything.

---

## 1. Product Overview

**Questik** is a life gamification web application. The core idea: real life as an RPG.
The user creates a character, chooses directions of personal development, receives AI-generated quests,
completes them in real life, earns coins and XP, and builds their character's stats.

**Key value:** Motivation through game mechanics + deep personalization through AI.

**MVP scope:** Single-player mode only. No parent-child functionality in MVP.

**Phase 2 (post-MVP):** Parent-child system where parents assign quests to children,
children request coins from parents (convertible to real money).

---

## 2. Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Frontend    | React + Vite + TypeScript           |
| Styling     | Tailwind CSS + shadcn/ui            |
| State       | Zustand + TanStack Query            |
| Backend     | Laravel 11 (REST API)               |
| Auth        | Laravel Sanctum (SPA cookie-based)  |
| Database    | PostgreSQL                          |
| ORM         | Eloquent (Laravel)                  |
| AI          | Anthropic Claude API (claude-haiku-4-5 for speed) |
| File Storage| Cloudflare R2 (proof photos)        |
| Containers  | Docker + docker-compose             |
| Proxy       | Nginx                               |

### Docker structure

```
questik/
├── docker-compose.yml
├── frontend/
│   ├── Dockerfile
│   └── (React Vite app)
├── backend/
│   ├── Dockerfile
│   └── (Laravel app)
└── nginx/
    └── nginx.conf
```

`docker compose up` starts 4 containers: `frontend`, `backend`, `postgres`, `nginx`.

---

## 3. Core Concept: Directions vs Aspects (IMPORTANT)

The system has two distinct layers:

### 3.1 Directions (Направления) — what the user DOES

The user selects **2-3 directions** during onboarding. These are personal, concrete activities.
Directions define what quests the AI generates. They also map to aspects via weights.

**Direction catalog (examples):**
```
Physical:     Running, Yoga, Swimming, Cycling, Gym, Martial Arts
Mental:       Reading, Language Learning, Meditation, Chess, Journaling
Creative:     Drawing, Knitting, Music, Writing, Cooking, Photography
Social:       Public Speaking, Volunteering, Networking
Professional: Programming, Financial Literacy, Study
```

The user can also add a **custom direction** — AI determines aspect weights from the description.

**Direction data model:**
```json
Direction {
  id
  name               // "Running", "Meditation", "Knitting"
  icon
  description
  isCustom           // false = from catalog, true = user-created
  aspectWeights {    // must sum to 100
    mind:        10,
    body:        60,
    charisma:    0,
    will:        30,
    prosperity:  0
  }
}

UserDirection {
  id
  userId
  directionId
  isActive           // max 2-3 active, others archived
  addedAt
}
```

**Weight examples:**
```
Running:     body 60, will 30, mind 10
Meditation:  will 50, mind 30, body 20
Knitting:    mind 35, charisma 35, will 30
Reading:     mind 70, will 20, charisma 10
Cooking:     charisma 40, mind 30, body 20, prosperity 10
```

### 3.2 Aspects (Аспекты) — what the user BUILDS

Five fixed aspects exist for every user. They are universal RPG-stats, like a character sheet.
They are always present — the user only chooses which ones to prioritize via their directions.

```
Mind        (Разум)    — learning, reading, thinking, languages
Body        (Тело)     — sport, health, nutrition, sleep
Charisma    (Харизма)  — communication, social skills, empathy
Will        (Воля)     — discipline, habits, mindset, stress resistance
Prosperity  (Достаток) — finance, career, productivity, skills
```

Visualization: **radar/pentagon chart** showing the user's character balance.

Quest rewards are distributed across aspects according to the direction's weights:
```json
aspectRewards: [
  { aspect: "body", xp: 30, coins: 15 },
  { aspect: "will", xp: 15, coins: 8  },
  { aspect: "mind", xp: 5,  coins: 2  }
]
```

---

## 4. Game Entities

### 4.1 Character

```
characters {
  id
  userId          (1:1)
  name
  avatar          // customizable sprite
  level           // overall level 1-100
  totalXP
  coins
  createdAt
}
```

**Level formula:** `XP threshold = 100 * level^1.5`

**Titles:** Novice → Seeker → Wanderer → Hero → Legend

### 4.2 Aspects (user progress)

```
user_aspects {
  id
  userId
  aspect          // enum: mind | body | charisma | will | prosperity
  level           // aspect level 1-20
  xp
}
```

### 4.3 Quests

```
quests {
  id
  userId
  directionId
  circleId        // null if personal quest
  title
  description
  type            // DAILY | WEEKLY | CHALLENGE
  difficulty      // EASY | MEDIUM | HARD | EPIC
  proofType       // CHECKBOX | PHOTO | TEXT_REPORT | TIMER
  aspectRewards   // JSON array
  deadline
  status          // QUEUED | ACTIVE | COMPLETED | FAILED
  isAIGenerated
  proofData       // JSON, stored on completion
  completedAt
  createdAt
}
```

**Reward table:**
| Difficulty | XP  | Coins | Duration |
|------------|-----|-------|----------|
| Easy       | 10  | 5     | 1 day    |
| Medium     | 25  | 15    | 3 days   |
| Hard       | 60  | 35    | 7 days   |
| Epic       | 150 | 100   | 14 days  |

---

## 5. AI Quest Generation

### 5.1 Generation schedule

- **Every Sunday at 22:00** — generate a weekly batch: 7-10 quests per active direction, stored with status `QUEUED`.
- **Every morning at 07:00** — unlock 1-2 quests per direction (change status to `ACTIVE`).
- **On demand** — if the user completes all active quests, generate an extra batch immediately.
- This creates daily freshness while minimizing AI API costs.

### 5.2 Generation context

```typescript
interface QuestGenerationContext {
  direction: string          // "Running"
  aspectWeights: object      // { body: 60, will: 30, mind: 10 }
  userLevel: number
  completedQuestsCount: number
  recentQuests: string[]     // last 5 titles, to avoid repetition
  preferredDifficulty: string
  seasonContext: string      // winter, summer, etc.
}
```

### 5.3 Prompt structure

```
System: You are a quest generator for a personal development app.
Generate specific, real-life achievable tasks.

Direction: {direction}
User level: {level}
Difficulty: {difficulty}
Recent quests (avoid repetition): {recentQuests}

Generate a quest with:
- title (max 50 chars)
- description (max 200 chars, specific and actionable)
- estimatedTime
- proofType: CHECKBOX | PHOTO | TEXT_REPORT | TIMER
- tip (short motivational hint)

Return JSON only.
```

---

## 6. Vow Mechanic (Обет)

A Vow is a commitment to perform a habit every day for N weeks.
It is **strictly personal** — not shareable or transferable.
It has a strict **time window** for daily check-in.

### 6.1 Data model

```
vows {
  id
  userId
  directionId
  title                // "Cold shower every morning"
  targetDays           // 14 | 28 | 56 | 84
  progress             // count of credited days (can decrease)
  windowStart          // "06:00"
  windowEnd            // "10:00"
  reminderAt           // push 30 min before windowEnd
  consecutiveMisses    // days missed in a row (resets on check-in)
  status               // ACTIVE | WARNING | GRACE | DECLINING | COMPLETED | ABANDONED
  dailyBonusCoins      // base 5, increases with streak
  completionBonus      // targetDays * 10 coins
  startDate
  completedAt
}

vow_checkins {
  id
  vowId
  scheduledDate
  completedAt          // null if missed
  withinWindow         // bool
  coinsEarned
}
```

### 6.2 State machine

```
ACTIVE         — normal, completing daily
  |
  | (miss day 1)
  v
WARNING        — grace day 1, progress unchanged
  |
  | (miss day 2)
  v
GRACE          — grace day 2, still no penalty, last chance
  |
  | (miss day 3)
  v
DECLINING      — progress -1 per missed day
  |
  | (complete a day)
  v
ACTIVE         — progress +1, streak resets
```

**Rules:**
- Progress cannot drop below 0.
- The vow never auto-cancels — only the user can abandon it.
- If progress reaches targetDays → COMPLETED + completion bonus paid out.
- The check-in button is disabled outside the time window.

### 6.3 Daily bonus scaling

```
Consecutive days without miss:
1-6 days:    +5 coins/day
7-13 days:   +8 coins/day
14-27 days:  +12 coins/day
28+ days:    +20 coins/day

Completion bonus: targetDays * 10 coins
```

### 6.4 Laravel Scheduler task

```php
// Runs every night at 00:05
Schedule::call(function () {
    // For each active vow where windowEnd has passed and no check-in today:
    //   consecutiveMisses++
    //   if consecutiveMisses == 1 → WARNING
    //   if consecutiveMisses == 2 → GRACE
    //   if consecutiveMisses >= 3 → progress--, status = DECLINING
    // For vows where check-in exists today:
    //   consecutiveMisses = 0, status = ACTIVE, progress++
    //   if progress >= targetDays → COMPLETED, pay out completionBonus
})->dailyAt('00:05');
```

---

## 7. Circle Social System (Круг)

### 7.1 Concept

A Circle is a group of 4-8 players with a shared quest pool.
Players see each other's activity and progress without navigating to a separate tab.
There is NO quest exclusivity — everyone can take any quest.
Social presence is created through visibility, not competition.

### 7.2 Data model

```
circles {
  id
  name
  inviteCode          // short code for inviting
  maxMembers          // 4-8
  weeklyGoal          // total quests the group aims to complete per week
  createdAt
}

circle_members {
  id
  circleId
  userId
  role                // LEADER | MEMBER
  weeklyScore         // points this week
  joinedAt
  lastActiveAt        // used for online indicator
}

circle_quests {
  id
  circleId
  directionId
  generatedFromUsers  // JSON array of userIds whose directions sourced this quest
  title
  description
  difficulty
  type                // PARALLEL | COLLECTIVE
  aspectRewards       // JSON
  participants        // JSON array of userIds who took this quest
  completions         // JSON array of userIds who completed it
  expiresAt           // end of week
}

weekly_goals {
  id
  circleId
  weekStart
  targetCount
  completedCount
  bonusCoins          // per member on success
  status              // IN_PROGRESS | COMPLETED | FAILED
}
```

### 7.3 Quest pool generation

Runs every Sunday at 22:00 per circle:

```
1. Collect active directions of all members:
   Max  → [Running, Reading]
   Anna → [Charisma, Reading]
   Dima → [Meditation, Running]

2. Aggregate by aspect weight:
   body: 2 contributors → 4 quests
   mind: 2 contributors → 4 quests
   will: 1 contributor  → 2 quests
   ...

3. Add 3 COLLECTIVE quests (universal, one per 5 aspects rotation)

4. Total pool: ~15-20 quests per week
```

### 7.4 Quest types in the circle

```
PARALLEL   — every member can take and complete independently
             (most quests are this type)

COLLECTIVE — requires ALL members to complete
             bonus reward if everyone finishes
             creates social accountability
```

### 7.5 Social presence UI (on the main dashboard — no tab switching required)

**Circle Activity Widget** (always visible on dashboard):
```
CIRCLE: Seekers     12/20 quests this week
[green] Max    — completed "Run 3km"      (5 min ago)
[yellow] Anna  — took "Read 20 pages"     (1 hour ago)
[red] Dima     — inactive 18 hours
```

**Activity Ticker** (narrow strip under navbar, real-time):
```
Max completed "Cold Shower" • Anna took the last Mind quest •
Collective quest completed 3/4 → Dima, hurry! •
```

**Quest card** — shows avatars of who is doing the same quest:
```
+---------------------------------------+
|  Body  MEDIUM  ·  Running             |
|  Run 3km without stopping             |
|                                       |
|  +25XP  +15 coins  4 days left        |
|                                       |
|  Also doing:                          |
|  [Max] [Anna]  Max, Anna              |
|                                       |
|          [Join]                       |
+---------------------------------------+
```

**Vow card** — shows circle members with same-direction vows:
```
+---------------------------------------+
|  Vow in circle:                       |
|  Dima   — day 12  (streak fire)       |
|  Anna   — day 8   (streak fire)       |
|  you    — day 5                       |
+---------------------------------------+
```

---

## 8. Coin Economy

### 8.1 Earning

| Source                        | Amount           |
|-------------------------------|------------------|
| Easy quest                    | 5 coins          |
| Medium quest                  | 15 coins         |
| Hard quest                    | 35 coins         |
| Epic quest                    | 100 coins        |
| Daily login                   | 5 coins          |
| Vow daily bonus               | 5-20 coins/day   |
| Vow completion bonus          | targetDays * 10  |
| Achievement unlock            | 10-500 coins     |
| Circle weekly goal completed  | 150 coins        |

### 8.2 Spending (Shop)

```
Avatar & Customization:
  Character skins          100-500 coins
  Quest completion effects  50-200 coins
  Profile frames            75-300 coins

Utilities:
  Streak Freeze (vow grace extension +1 day)   50 coins
  Quest Reroll (regenerate one quest)          25 coins
  XP Boost x2 for 24h                        100 coins
```

### 8.3 Economy balance target

Earn/Spend ratio: **1:0.7** — users should always feel they're accumulating,
but the shop should feel meaningful.

---

## 9. Achievements

```
achievements {
  id
  title
  description
  icon
  condition       // JSON rule (evaluated server-side)
  rewardCoins
  rarity          // COMMON | RARE | EPIC | LEGENDARY
}

user_achievements {
  id
  userId
  achievementId
  unlockedAt
}
```

**MVP achievement examples:**
```
"First Step"      — complete first quest              (10 coins, COMMON)
"Week on Fire"    — 7-day consecutive vow streak      (50 coins, RARE)
"Polymath"        — unlock 3 directions               (25 coins, COMMON)
"Century"         — complete 100 quests               (200 coins, EPIC)
"Marathoner"      — 30-day vow streak                 (500 coins, LEGENDARY)
"Oath-Keeper"     — complete a 28-day vow             (300 coins, EPIC)
"Reliable"        — complete 10 circle quests         (100 coins, RARE)
```

---

## 10. Full Database Schema

```sql
users
  id, email, name, avatar_url, created_at

characters
  id, user_id (FK, unique), name, avatar, level, total_xp, coins, created_at

directions
  id, name, icon, description, aspect_weights (JSON), is_custom, created_at

user_directions
  id, user_id, direction_id, is_active, added_at

user_aspects
  id, user_id, aspect (enum), level, xp

quests
  id, user_id, direction_id, circle_id (nullable),
  title, description, type (enum), difficulty (enum),
  proof_type (enum), aspect_rewards (JSON),
  deadline, status (enum), is_ai_generated,
  proof_data (JSON), completed_at, created_at

vows
  id, user_id, direction_id,
  title, target_days, progress,
  window_start (time), window_end (time), reminder_at (time),
  consecutive_misses, status (enum),
  daily_bonus_coins, completion_bonus,
  start_date, completed_at

vow_checkins
  id, vow_id, scheduled_date, completed_at, within_window (bool), coins_earned

circles
  id, name, invite_code, max_members, weekly_goal, created_at

circle_members
  id, circle_id, user_id, role (enum), weekly_score, joined_at, last_active_at

circle_quests
  id, circle_id, direction_id, generated_from_users (JSON),
  title, description, difficulty (enum), type (enum),
  aspect_rewards (JSON), participants (JSON), completions (JSON), expires_at

weekly_goals
  id, circle_id, week_start, target_count, completed_count, bonus_coins, status (enum)

achievements
  id, title, description, icon, condition (JSON), reward_coins, rarity (enum)

user_achievements
  id, user_id, achievement_id, unlocked_at

coin_transactions
  id, user_id, amount, type (enum: EARNED | SPENT), source_id, description, created_at
```

---

## 11. API Endpoints

```
POST   /api/auth/register
POST   /api/auth/login
POST   /api/auth/logout

POST   /api/onboarding/complete       // select directions, create character

GET    /api/character                 // get character + stats
GET    /api/character/aspects         // radar chart data

GET    /api/directions                // full catalog
GET    /api/directions/my             // user's active directions
POST   /api/directions                // add custom direction
PATCH  /api/directions/{id}/toggle    // activate/deactivate

GET    /api/quests/active             // user's active quests
POST   /api/quests/generate           // trigger on-demand generation
POST   /api/quests/{id}/complete      // submit proof
POST   /api/quests/{id}/reroll        // regenerate (costs 25 coins)

GET    /api/vows                      // user's vows
POST   /api/vows                      // create new vow
POST   /api/vows/{id}/checkin         // daily check-in
POST   /api/vows/{id}/abandon         // give up on vow
GET    /api/vows/{id}/circle-members  // who else in circle has a similar vow

GET    /api/circle                    // user's circle info + members
POST   /api/circle                    // create circle
POST   /api/circle/join               // join by invite code
GET    /api/circle/quests             // shared quest pool with participants
POST   /api/circle/quests/{id}/join   // add self to participants
POST   /api/circle/quests/{id}/complete
GET    /api/circle/activity           // live activity feed

GET    /api/shop/items
POST   /api/shop/purchase

GET    /api/achievements              // all achievements with progress
GET    /api/achievements/unlocked
```

---

## 12. User Flow (MVP)

### Onboarding (3 screens)

```
Screen 1: "Create your hero"
  → Choose name + base avatar

Screen 2: "Choose your path"
  → Direction cards, select 2-3
  → AI starts generating first quests in background

Screen 3: "Your first quests are ready!"
  → Preview of 3 quests
  → CTA: "Start the adventure"
```

### Main Dashboard layout

```
[Avatar] Alex  Lv.5
XP bar  340/559
Coins: 235

[Streak indicators per direction]

ACTIVE QUESTS
  [Quest card] — with aspect reward preview + who else is doing it

CIRCLE ACTIVITY WIDGET
  Live feed of circle members' actions

BOTTOM NAV: Quests | Progress | Circle | Shop
```

### Quest completion flow

```
Tap "Complete"
  → Proof screen (by type):
     CHECKBOX     → "I did it!" button
     PHOTO        → upload photo
     TIMER        → run timer, auto-complete
     TEXT_REPORT  → write 2-3 sentences
  → Reward animation (coins + XP fly to counter)
  → Achievement check (server-side)
  → New quest unlocked notification
```

---

## 13. Laravel Scheduled Tasks

```php
// Vow state machine — daily at 00:05
Schedule::call('App\Jobs\ProcessVowCheckins')->dailyAt('00:05');

// Unlock queued quests — daily at 07:00
Schedule::call('App\Jobs\UnlockDailyQuests')->dailyAt('07:00');

// Generate weekly quest batches — every Sunday at 22:00
Schedule::call('App\Jobs\GenerateWeeklyQuests')->weeklyOn(0, '22:00');

// Generate circle quest pools — every Sunday at 22:00
Schedule::call('App\Jobs\GenerateCircleQuestPools')->weeklyOn(0, '22:00');

// Evaluate weekly circle goals — every Sunday at 23:55
Schedule::call('App\Jobs\EvaluateWeeklyGoals')->weeklyOn(0, '23:55');

// Daily login bonus — daily at 00:01
Schedule::call('App\Jobs\GrantDailyLoginBonus')->dailyAt('00:01');
```

---

## 14. Development Phases

### MVP (Phase 1) — single player
- [ ] Docker setup (frontend + backend + postgres + nginx)
- [ ] Auth (register, login, Sanctum)
- [ ] Onboarding (direction selection, character creation)
- [ ] AI quest generation (weekly batch + daily unlock)
- [ ] Quest completion (all 4 proof types)
- [ ] Vow system (full state machine, time window, grace period)
- [ ] 5 aspects + character progression (XP, levels)
- [ ] Coin economy + transactions log
- [ ] 10 base achievements
- [ ] Basic shop (3-5 items)
- [ ] Radar chart (aspect visualization)

### Phase 2 — Social
- [ ] Circle creation and joining
- [ ] Circle quest pool generation
- [ ] Circle activity feed (real-time, Laravel Echo / Pusher)
- [ ] Vow social cards (who else is doing similar vows)
- [ ] Weekly collective goal
- [ ] Online indicators

### Phase 3 — Parent-Child
- [ ] Parent account type
- [ ] Parent assigns quests to child
- [ ] Child requests coins from parent
- [ ] Parent approval flow
- [ ] Family dashboard

### Phase 4 — Depth
- [ ] Push notifications
- [ ] Progress analytics (charts, history)
- [ ] Direction skill trees
- [ ] Weekly PvP challenges between circles
- [ ] Seasonal events

---

## 15. Key Design Decisions (rationale)

| Decision | Rationale |
|----------|-----------|
| Directions vs Aspects two-layer system | Directions are personal and relatable (running, knitting). Aspects are universal RPG stats for comparison. Quests feel personal; progress is comparable. |
| Weekly batch generation, daily unlock | Minimizes AI API costs. Creates daily reason to open app. Users can anticipate quests. On-demand extra batch rewards active users. |
| Vow grace period (no instant cancel) | Real habit formation is not linear. 2-day grace prevents discouragement. Progress decay instead of reset maintains investment. |
| No exclusive quests in circles | Exclusivity creates toxicity and frustration. Social presence through visibility (who's doing it) creates motivation without conflict. |
| 5 fixed aspects, user-chosen directions | Fixed aspects = radar chart, cross-user comparison, multi-aspect quest rewards. Directions = personal relevance and AI context quality. |
| Vows are strictly personal | Habits are internal. Circle visibility of vow progress creates motivation without making vows feel like obligations to others. |
