<?php

namespace App\Http\Controllers;

use App\Models\CoinTransaction;
use App\Models\ShopItem;
use App\Models\UserPurchase;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function items(Request $request)
    {
        $purchased = $request->user()
            ->purchases()
            ->pluck('shop_item_id')
            ->toArray();

        $items = ShopItem::where('is_active', true)->get()->map(fn($item) => array_merge($item->toArray(), [
            'is_purchased' => in_array($item->id, $purchased),
        ]));

        return response()->json(['items' => $items]);
    }

    public function purchase(Request $request)
    {
        $data = $request->validate([
            'item_id' => 'required|exists:shop_items,id',
        ]);

        $user = $request->user();
        $item = ShopItem::findOrFail($data['item_id']);

        if (UserPurchase::where('user_id', $user->id)->where('shop_item_id', $item->id)->exists()) {
            return response()->json(['message' => 'Already purchased'], 422);
        }

        if (!$user->character->spendCoins($item->price)) {
            return response()->json(['message' => 'Not enough coins'], 422);
        }

        UserPurchase::create([
            'user_id'      => $user->id,
            'shop_item_id' => $item->id,
            'purchased_at' => now(),
        ]);

        CoinTransaction::record($user->id, -$item->price, 'SHOP', "Покупка: {$item->name}", 'shop_item', $item->id);

        return response()->json([
            'message'   => 'Purchased',
            'character' => $user->character->fresh(),
        ]);
    }
}
