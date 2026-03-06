<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAspect extends Model
{
    protected $fillable = ['user_id', 'aspect', 'level', 'xp'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function addXp(int $amount): void
    {
        $this->xp += $amount;
        $this->level = $this->calculateLevel($this->xp);
        $this->save();
    }

    private function calculateLevel(int $xp): int
    {
        // Aspect max level 20: threshold = 50 * level^1.4
        $level = 1;
        while ($level < 20) {
            $threshold = (int) (50 * pow($level, 1.4));
            if ($xp < $threshold) break;
            $level++;
        }
        return $level;
    }

    public static function labels(): array
    {
        return [
            'mind'       => 'Разум',
            'body'       => 'Тело',
            'charisma'   => 'Харизма',
            'will'       => 'Воля',
            'prosperity' => 'Достаток',
        ];
    }
}
