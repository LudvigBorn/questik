<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VowCheckin extends Model
{
    protected $fillable = ['vow_id', 'scheduled_date', 'completed_at', 'within_window', 'coins_earned'];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_at'   => 'datetime',
        'within_window'  => 'boolean',
    ];

    public function vow()
    {
        return $this->belongsTo(Vow::class);
    }
}
