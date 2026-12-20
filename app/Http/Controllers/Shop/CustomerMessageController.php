<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Repositories\ShopUserChatsRepository;
use App\Repositories\ShopUserRepository;
use Illuminate\Http\Request;

class CustomerMessageController extends Controller
{
    public function index()
    {
        return view('shop.chat.index');
    }

    /** AI reply suggestions for the open chat; the seller picks, edits and sends. */
    public function aiSuggest(\Illuminate\Http\Request $request)
    {
        $request->validate(['user_id' => 'required|integer']);

        $shop = generaleSetting('shop');
        $suggestions = $shop ? \App\Services\ChatReplyAi::suggest($shop, (int) $request->user_id) : null;

        if ($suggestions === null) {
            return response()->json(['message' => __('AI suggestions are not available right now.')], 422);
        }

        return response()->json(['suggestions' => $suggestions]);
    }

    // public function fetchMessages($userId)
    // {
    //     $messages = ShopUserChatsRepository::query()->where('user_id', $userId)->where('shop_id', auth()->user()->shop->id)->get();

    //     dd($messages);

    //     return response()->json($messages);
    // }
}
