<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Services\AccountStateService;
use OGame\Services\CosmeticService;
use OGame\Services\PlayerService;

/**
 * The account of the player: name, looks, password, recon and vacation.
 */
class OptionsController extends OGameController
{
    /**
     * @throws Exception
     */
    public function index(AccountStateService $state): View
    {
        $this->setBodyId('preferences');

        return view('ingame.base')->with(['page' => 'account', 'screen' => 'account', 'state' => $state->page()]);
    }

    /**
     * Changes the name of the player, once a week at most.
     */
    public function name(Request $request, PlayerService $player): JsonResponse
    {
        $input = $request->validate(['name' => 'required|string|max:20', 'password' => 'required|string']);

        if ($player->getLastUsernameChange()?->addWeek()->isFuture()) {
            return $this->problem(__('t_interface.account.name_too_soon'));
        }
        if (!Hash::check($input['password'], $player->getUser()->password)) {
            return $this->problem(__('t_interface.account.wrong_password'));
        }

        $check = $player->isUsernameValid($input['name']);
        if (!$check['valid']) {
            return $this->problem($check['error']);
        }

        $player->setUsername($input['name']);
        $player->save();

        return $this->done();
    }

    /**
     * Puts on something that the player has won, or a portrait. Without a name, takes it off.
     */
    public function look(Request $request, PlayerService $player, CosmeticService $cosmetics): JsonResponse
    {
        $input = $request->validate(['kind' => ['required', Rule::in(CosmeticService::KINDS)], 'name' => 'nullable|string']);

        try {
            $cosmetics->wear($player->getUser(), $input['kind'], $input['name'] ?? null);
        } catch (Exception $e) {
            return $this->problem($e->getMessage());
        }

        return $this->done();
    }

    public function password(Request $request, PlayerService $player): JsonResponse
    {
        $input = $request->validate([
            'current' => 'required|string',
            'password' => 'required|string|min:8|max:128',
            'repeated' => 'required|string',
        ]);

        if (!Hash::check($input['current'], $player->getUser()->password)) {
            return $this->problem(__('t_interface.account.wrong_password'));
        }
        if ($input['password'] !== $input['repeated']) {
            return $this->problem(__('t_interface.account.different_passwords'));
        }

        $player->getUser()->forceFill(['password' => Hash::make($input['password'])])->save();

        return $this->done();
    }

    /**
     * Sets how many Recon Drones leave on every mission. Without an amount, the game decides.
     */
    public function drones(Request $request, PlayerService $player): JsonResponse
    {
        $input = $request->validate(['amount' => 'nullable|integer|min:1|max:1000000']);

        $player->setEspionageProbesAmount(isset($input['amount']) ? (int)$input['amount'] : null);
        $player->save();

        return $this->done();
    }

    /**
     * Starts or ends the vacation.
     */
    public function vacation(Request $request, PlayerService $player): JsonResponse
    {
        $isStart = $request->validate(['active' => 'required|boolean'])['active'];

        if ((bool)$isStart === $player->isInVacationMode()) {
            return $this->done();
        }
        if ($isStart) {
            if (!$player->canActivateVacationMode()) {
                return $this->problem(__('t_ingame.options.msg_vacation_fleets_in_transit'));
            }
            $player->activateVacationMode();
        } else {
            if (!$player->canDeactivateVacationMode()) {
                return $this->problem(__('t_ingame.options.msg_vacation_min_duration'));
            }
            $player->deactivateVacationMode();
        }

        return $this->done();
    }

    private function done(): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    private function problem(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message]);
    }
}
