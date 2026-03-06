<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Direction;
use App\Models\ShopItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDirections();
        $this->seedAchievements();
        $this->seedShopItems();
    }

    private function seedDirections(): void
    {
        $directions = [
            // Physical
            ['name' => 'Бег',           'icon' => '🏃', 'category' => 'physical',     'w_mind' => 10, 'w_body' => 60, 'w_charisma' => 0,  'w_will' => 30, 'w_prosperity' => 0],
            ['name' => 'Йога',          'icon' => '🧘', 'category' => 'physical',     'w_mind' => 20, 'w_body' => 50, 'w_charisma' => 0,  'w_will' => 30, 'w_prosperity' => 0],
            ['name' => 'Плавание',      'icon' => '🏊', 'category' => 'physical',     'w_mind' => 10, 'w_body' => 70, 'w_charisma' => 0,  'w_will' => 20, 'w_prosperity' => 0],
            ['name' => 'Зал',           'icon' => '🏋️', 'category' => 'physical',     'w_mind' => 5,  'w_body' => 65, 'w_charisma' => 5,  'w_will' => 25, 'w_prosperity' => 0],
            ['name' => 'Велосипед',     'icon' => '🚴', 'category' => 'physical',     'w_mind' => 10, 'w_body' => 65, 'w_charisma' => 0,  'w_will' => 25, 'w_prosperity' => 0],
            ['name' => 'Единоборства',  'icon' => '🥋', 'category' => 'physical',     'w_mind' => 15, 'w_body' => 55, 'w_charisma' => 5,  'w_will' => 25, 'w_prosperity' => 0],
            // Mental
            ['name' => 'Чтение',        'icon' => '📚', 'category' => 'mental',       'w_mind' => 70, 'w_body' => 0,  'w_charisma' => 10, 'w_will' => 20, 'w_prosperity' => 0],
            ['name' => 'Изучение языка','icon' => '🗣️', 'category' => 'mental',       'w_mind' => 60, 'w_body' => 0,  'w_charisma' => 30, 'w_will' => 10, 'w_prosperity' => 0],
            ['name' => 'Медитация',     'icon' => '🧘', 'category' => 'mental',       'w_mind' => 30, 'w_body' => 20, 'w_charisma' => 0,  'w_will' => 50, 'w_prosperity' => 0],
            ['name' => 'Шахматы',       'icon' => '♟️', 'category' => 'mental',       'w_mind' => 75, 'w_body' => 0,  'w_charisma' => 10, 'w_will' => 15, 'w_prosperity' => 0],
            ['name' => 'Дневник',       'icon' => '📓', 'category' => 'mental',       'w_mind' => 50, 'w_body' => 0,  'w_charisma' => 0,  'w_will' => 50, 'w_prosperity' => 0],
            // Creative
            ['name' => 'Рисование',     'icon' => '🎨', 'category' => 'creative',     'w_mind' => 35, 'w_body' => 0,  'w_charisma' => 35, 'w_will' => 30, 'w_prosperity' => 0],
            ['name' => 'Вязание',       'icon' => '🧶', 'category' => 'creative',     'w_mind' => 35, 'w_body' => 0,  'w_charisma' => 35, 'w_will' => 30, 'w_prosperity' => 0],
            ['name' => 'Музыка',        'icon' => '🎵', 'category' => 'creative',     'w_mind' => 40, 'w_body' => 5,  'w_charisma' => 30, 'w_will' => 25, 'w_prosperity' => 0],
            ['name' => 'Писательство',  'icon' => '✍️', 'category' => 'creative',     'w_mind' => 55, 'w_body' => 0,  'w_charisma' => 25, 'w_will' => 20, 'w_prosperity' => 0],
            ['name' => 'Кулинария',     'icon' => '👨‍🍳', 'category' => 'creative',    'w_mind' => 30, 'w_body' => 20, 'w_charisma' => 40, 'w_will' => 10, 'w_prosperity' => 0],
            // Social
            ['name' => 'Публ. выступления','icon' => '🎤', 'category' => 'social',   'w_mind' => 20, 'w_body' => 5,  'w_charisma' => 55, 'w_will' => 20, 'w_prosperity' => 0],
            ['name' => 'Волонтёрство',  'icon' => '🤝', 'category' => 'social',       'w_mind' => 10, 'w_body' => 10, 'w_charisma' => 60, 'w_will' => 20, 'w_prosperity' => 0],
            ['name' => 'Нетворкинг',    'icon' => '👥', 'category' => 'social',       'w_mind' => 15, 'w_body' => 0,  'w_charisma' => 65, 'w_will' => 10, 'w_prosperity' => 10],
            // Professional
            ['name' => 'Программирование','icon' => '💻', 'category' => 'professional','w_mind' => 50, 'w_body' => 0, 'w_charisma' => 5,  'w_will' => 20, 'w_prosperity' => 25],
            ['name' => 'Финансы',       'icon' => '💰', 'category' => 'professional', 'w_mind' => 30, 'w_body' => 0,  'w_charisma' => 10, 'w_will' => 20, 'w_prosperity' => 40],
            ['name' => 'Учёба',         'icon' => '🎓', 'category' => 'professional', 'w_mind' => 60, 'w_body' => 0,  'w_charisma' => 5,  'w_will' => 25, 'w_prosperity' => 10],
        ];

        foreach ($directions as $d) {
            Direction::firstOrCreate(['name' => $d['name']], $d);
        }
    }

    private function seedAchievements(): void
    {
        $achievements = [
            ['key' => 'first_quest',   'title' => 'Первый шаг',     'description' => 'Выполни свой первый квест',           'icon' => '👣', 'rarity' => 'COMMON',    'reward_coins' => 10],
            ['key' => 'quests_10',     'title' => 'Десятка',         'description' => 'Выполни 10 квестов',                  'icon' => '🔟', 'rarity' => 'COMMON',    'reward_coins' => 25],
            ['key' => 'quests_50',     'title' => 'Полтинник',       'description' => 'Выполни 50 квестов',                  'icon' => '🎯', 'rarity' => 'RARE',      'reward_coins' => 100],
            ['key' => 'quests_100',    'title' => 'Сотня',           'description' => 'Выполни 100 квестов',                 'icon' => '💯', 'rarity' => 'EPIC',      'reward_coins' => 200],
            ['key' => 'first_vow',     'title' => 'Обетованный',     'description' => 'Прими свой первый обет',              'icon' => '🔥', 'rarity' => 'COMMON',    'reward_coins' => 15],
            ['key' => 'vow_week',      'title' => 'Неделя огня',     'description' => '7 дней подряд в обете',               'icon' => '🏅', 'rarity' => 'RARE',      'reward_coins' => 50],
            ['key' => 'vow_month',     'title' => 'Марафонец',       'description' => '30 дней подряд в обете',              'icon' => '🥇', 'rarity' => 'EPIC',      'reward_coins' => 200],
            ['key' => 'vow_complete',  'title' => 'Слово держу',     'description' => 'Завершить обет полностью',            'icon' => '⚔️', 'rarity' => 'EPIC',      'reward_coins' => 300],
            ['key' => 'coins_1000',    'title' => 'Монетный двор',   'description' => 'Накопи 1000 монет',                   'icon' => '💎', 'rarity' => 'RARE',      'reward_coins' => 50],
            ['key' => 'joined_circle', 'title' => 'Не один',         'description' => 'Вступи в круг',                       'icon' => '🤝', 'rarity' => 'COMMON',    'reward_coins' => 20],
        ];

        foreach ($achievements as $a) {
            Achievement::firstOrCreate(['key' => $a['key']], $a);
        }
    }

    private function seedShopItems(): void
    {
        $items = [
            ['name' => 'Синий рыцарь',    'icon' => 'knight-blue',    'category' => 'AVATAR',   'price' => 200],
            ['name' => 'Лесной маг',      'icon' => 'mage-green',     'category' => 'AVATAR',   'price' => 350],
            ['name' => 'Золотой герой',   'icon' => 'hero-gold',      'category' => 'AVATAR',   'price' => 500],
            ['name' => 'Огненный эффект', 'icon' => 'effect-fire',    'category' => 'EFFECT',   'price' => 150],
            ['name' => 'Звёздный эффект', 'icon' => 'effect-stars',   'category' => 'EFFECT',   'price' => 100],
            ['name' => 'Золотая рамка',   'icon' => 'frame-gold',     'category' => 'FRAME',    'price' => 300],
            ['name' => 'Заморозка обета', 'icon' => 'freeze',         'category' => 'UTILITY',  'price' => 50],
        ];

        foreach ($items as $item) {
            ShopItem::firstOrCreate(['name' => $item['name']], array_merge($item, ['description' => null]));
        }
    }
}
