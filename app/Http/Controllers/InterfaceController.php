<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OGame\Services\AccountStateService;
use OGame\Services\AllianceStateService;
use OGame\Services\BasesStateService;
use OGame\Services\ContactStateService;
use OGame\Services\DepotStateService;
use OGame\Services\FleetStateService;
use OGame\Services\HubStateService;
use OGame\Services\InterfaceStateService;
use OGame\Services\MarketStateService;
use OGame\Services\MerchantStateService;
use OGame\Services\NoteService;
use OGame\Services\ProductionStateService;
use OGame\Services\RankingStateService;
use OGame\Services\ReportStateService;
use OGame\Services\ServerStateService;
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
        MarketStateService $market,
        MerchantStateService $merchant,
        RankingStateService $ranking,
        StaffStateService $staff,
        ProductionStateService $production,
        AccountStateService $account,
        NoteService $notes,
        ServerStateService $server,
        HubStateService $hub,
        DepotStateService $depot,
        BasesStateService $bases,
    ): JsonResponse {
        return response()->json(match ($request->input('page')) {
            'base' => $interface->base(),
            'fleet' => $fleets->page(),
            'reports' => $reports->page($request->string('folder')->value(), $request->integer('p', 1)),
            'chat' => $contacts->conversations($request->integer('playerId'), $request->integer('allianceId')),
            'comrades' => $contacts->comradesPage(),
            'alliance' => $alliances->page($request->integer('alliance_id')),
            'market' => $market->page(),
            'merchant' => $merchant->page(),
            'ranking' => $ranking->page($request->integer('category') === 2, $request->integer('type'), $request->integer('p'), $request->integer('searchRelId')),
            'staff' => $staff->page(),
            'production' => $production->page(),
            'account' => $account->page(),
            'notes' => $notes->page(),
            'server' => $server->page(),
            'hub' => $hub->page(),
            'depot' => $depot->page(),
            'bases' => $bases->page(),
            default => $interface->frame(),
        });
    }
}
