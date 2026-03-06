<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopItem extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'category', 'price', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
