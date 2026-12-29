<?php

namespace OGame\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Services\PlayerService;
use RuntimeException;

class PlanetAbandonController extends OGameController
{
    /**
     * Rename the current planet.
     *
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function rename(PlayerService $player): JsonResponse
    {
        // Get form data
        $planetName = request('newPlanetName');

        // Validate planet name
        if ($player->planets->current()->isValidPlanetName($planetName) === false) {
            $errorText = $player->planets->current()->isMoon() ? __('t_ingame.planet_abandon.msg_invalid_moon_name') : __('t_ingame.planet_abandon.msg_invalid_planet_name');

            return response()->json([
                'status' => 'error',
                'errorbox' => [
                    'type' => 'fadeBox',
                    'text' => $errorText,
                    'failed' => true,
                ],
            ]);
        }

        // Update planet name
        $player->planets->current()->setPlanetName($planetName);

        $successText = $player->planets->current()->isMoon() ? __('t_ingame.planet_abandon.msg_moon_renamed') : __('t_ingame.planet_abandon.msg_planet_renamed');

        // Return JSON response
        return response()->json([
            'status' => 'success',
            'errorbox' => [
                'type' => 'fadeBox',
                'text' => $successText,
                'failed' => false,
            ],
        ]);
    }

    /**
     * Abandons the current base for good.
     */
    public function abandon(Request $request, PlayerService $player): JsonResponse
    {
        $base = $player->planets->current();

        // The player may have gone to another base in another window since the question was asked.
        if ($request->has('id') && $request->integer('id') !== $base->getPlanetId()) {
            return $this->problem(__('t_interface.abandon.other_base'));
        }
        if (!$player->isPasswordValid($request->string('password')->value())) {
            return $this->problem(__('t_interface.account.wrong_password'));
        }

        try {
            $base->abandonPlanet();
        } catch (RuntimeException) {
            return $this->problem(__($player->planets->planetCount() < 2 ? 't_interface.abandon.last_base' : 't_interface.abandon.fleets_away'));
        }

        return response()->json(['success' => true]);
    }

    private function problem(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message]);
    }
}
