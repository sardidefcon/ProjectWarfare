<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Services\InterfaceStateService;
use OGame\Services\SearchService;

/**
 * Looks for players, bases and alliances by their names.
 */
class SearchController extends OGameController
{
    /**
     * @throws Exception
     */
    public function index(InterfaceStateService $interface): View
    {
        return view('ingame.base')->with(['page' => 'search', 'screen' => 'search', 'state' => $interface->frame()]);
    }

    public function search(Request $request, SearchService $search): JsonResponse
    {
        $input = $request->validate([
            'text' => 'required|string|min:2|max:30',
            'in' => 'required|in:players,bases,alliances',
        ]);

        return response()->json(['found' => match ($input['in']) {
            'players' => $search->players($input['text'], (int)auth()->id()),
            'bases' => $search->bases($input['text'], (int)auth()->id()),
            default => $search->alliances($input['text']),
        }]);
    }
}
