<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TourController extends Controller
{
    /** Remembers that the user finished or skipped the tour of a page, so it does not start by itself again. */
    public function seen(Request $request, string $page)
    {
        abort_unless(array_key_exists($page, config('tours', [])), 404);

        $user = $request->user();
        $seen = $user->tours_seen ?? [];

        if (! in_array($page, $seen, true)) {
            $user->tours_seen = [...$seen, $page];
            $user->save();
        }

        return response()->noContent();
    }
}