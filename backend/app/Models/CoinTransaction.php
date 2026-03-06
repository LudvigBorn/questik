<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoinTransaction extends Model
{
    protected $fillable = [
        'user_id', 'amount', 'type', 'source_type', 'source_id', 'description',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(int $userId, int $amount, string $type, string $description, ?string $sourceType = null, ?int $sourceId = null): self
    {
        return self::create([
            'user_id'     => $userId,
            'amount'      => $amount,
            'type'        => $type,
            'description' => $description,
            'source_type' => $sourceType,
            'source_id'   => $sourceId,
        ]);
    }
}
