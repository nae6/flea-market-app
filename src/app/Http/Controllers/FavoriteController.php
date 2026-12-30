<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    /**
     * いいねの切り替え
     *
     * @return RedirectResponse
     */
    public function toggle(Item $item)
    {
        $item->favorites()->toggle(Auth::id());

        return redirect()->back();
    }
}
