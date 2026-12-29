<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Services\AllianceStateService;
use OGame\Services\ContactStateService;
use OGame\Services\FleetStateService;
use OGame\Services\InterfaceStateService;
use OGame\Services\MerchantStateService;
use OGame\Services\RankingStateService;
use OGame\Services\ReportStateService;
use OGame\Services\StaffStateService;

/**
 * Keeps the interface up to date without reloading the page.
 */
class InterfaceController extends OGameController
{
    /**
     * Current state of the frame, together with that of the page the player is looking at.
     *
     * @throws Exception
     */
    public function state(
        Request $request,
        InterfaceStateService $interface,
        FleetStateService $fleets,
        ReportStateService $reports,
        ContactStateService $contacts,
        AllianceStateService $alliances,
        MerchantStateService $merchant,
        RankingStateService $ranking,
        StaffStateService $staff,
    ): JsonResponse {
        return response()->json(match ($request->input('page')) {
            'base' => $interface->base(),
            'fleet' => $fleets->page(),
            'reports' => $reports->page($request->string('folder')->value(), $request->integer('p', 1)),
            'chat' => $contacts->conversations($request->integer('playerId'), $request->integer('allianceId')),
            'comrades' => $contacts->comradesPage(),
            'alliance' => $alliances->page($request->integer('alliance_id')),
            'merchant' => $merchant->page(),
            'ranking' => $ranking->page($request->integer('category') === 2, $request->integer('type'), $request->integer('p'), $request->integer('searchRelId')),
            'staff' => $staff->page(),
            default => $interface->frame(),
        });
    }
}
