<?php

namespace OGame\Http\Controllers;

use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Enums\CharacterClass;
use OGame\Services\CommanderCreationService;

/**
 * The first page of a new player, where they create their commander.
 */
class CommanderController extends OGameController
{
    /**
     * @throws Exception
     */
    public function index(CommanderCreationService $creation): View|RedirectResponse
    {
        if (!$creation->isOpen()) {
            return redirect()->route('overview.index');
        }
        $this->setBodyId('commander');

        return view('ingame.base')->with(['page' => 'commander', 'screen' => 'commander', 'state' => $creation->page()]);
    }

    /**
     * Saves the name and the portrait.
     */
    public function introduce(Request $request, CommanderCreationService $creation): JsonResponse
    {
        $input = $request->validate(['name' => 'required|string', 'avatar' => ['required', Rule::in(config('avatars'))]]);

        return $this->attempt(fn () => $creation->introduce(trim($input['name']), $input['avatar']));
    }

    /**
     * Starts the game, with a class or without it.
     */
    public function finish(Request $request, CommanderCreationService $creation): JsonResponse
    {
        $request->validate(['class' => ['nullable', Rule::enum(CharacterClass::class)]]);

        return $this->attempt(fn () => $creation->finish($request->enum('class', CharacterClass::class)));
    }

    private function attempt(Closure $order): JsonResponse
    {
        try {
            $order();
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }
}
