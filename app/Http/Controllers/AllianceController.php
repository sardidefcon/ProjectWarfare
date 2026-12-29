<?php

namespace OGame\Http\Controllers;

use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OGame\Models\AllianceRank;
use OGame\Services\AllianceService;
use OGame\Services\AllianceStateService;

class AllianceController extends OGameController
{
    public function __construct(private AllianceService $alliances)
    {
    }

    /**
     * Shows the alliance page, which the interface draws from the state.
     *
     * @throws Exception
     */
    public function index(Request $request, AllianceStateService $state): View
    {
        return $this->show($request->integer('alliance_id'), $state);
    }

    /**
     * Shows the alliance page with the details of one of the alliances open.
     *
     * @throws Exception
     */
    public function show(int $alliance_id, AllianceStateService $state): View
    {
        $this->setBodyId('alliance');

        return view('ingame.base')->with(['page' => 'alliance', 'screen' => 'alliance', 'state' => $state->page($alliance_id)]);
    }

    /**
     * Founds an alliance.
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'tag' => 'required|string|min:3|max:8',
            'name' => 'required|string|min:3|max:30',
        ]);

        return $this->perform('msg_created', fn () => $this->alliances->createAlliance((int)auth()->id(), $input['tag'], $input['name']));
    }

    /**
     * Asks to join an alliance.
     */
    public function apply(Request $request): JsonResponse
    {
        $input = $request->validate([
            'alliance_id' => 'required|integer|exists:alliances,id',
            'message' => 'nullable|string|max:2000',
        ]);

        return $this->perform('msg_applied', fn () => $this->alliances->applyToAlliance((int)auth()->id(), (int)$input['alliance_id'], $input['message'] ?? null));
    }

    public function leave(): JsonResponse
    {
        return $this->perform('msg_left', fn () => $this->alliances->leaveAlliance((int)auth()->id()));
    }

    public function disband(): JsonResponse
    {
        return $this->performInside('msg_disbanded', fn (int $allianceId) => $this->alliances->disbandAlliance($allianceId, (int)auth()->id()));
    }

    public function acceptApplication(Request $request): JsonResponse
    {
        $input = $request->validate(['application_id' => 'required|integer|exists:alliance_applications,id']);

        return $this->perform('msg_accepted', fn () => $this->alliances->acceptApplication((int)$input['application_id'], (int)auth()->id()));
    }

    public function rejectApplication(Request $request): JsonResponse
    {
        $input = $request->validate(['application_id' => 'required|integer|exists:alliance_applications,id']);

        return $this->perform('msg_rejected', fn () => $this->alliances->rejectApplication((int)$input['application_id'], (int)auth()->id()));
    }

    public function kickMember(Request $request): JsonResponse
    {
        $input = $request->validate(['user_id' => 'required|integer']);

        return $this->performInside('msg_kicked_success', fn (int $allianceId) => $this->alliances->kickMember($allianceId, (int)$input['user_id'], (int)auth()->id()));
    }

    /**
     * Gives a member another rank, or none.
     */
    public function assignRank(Request $request): JsonResponse
    {
        $input = $request->validate(['user_id' => 'required|integer', 'rank_id' => 'nullable|integer']);
        $rankId = isset($input['rank_id']) ? (int)$input['rank_id'] : null;

        return $this->performInside('msg_rank_assigned', fn (int $allianceId) => $this->alliances->assignRank($allianceId, (int)$input['user_id'], $rankId, (int)auth()->id()));
    }

    public function createRank(Request $request): JsonResponse
    {
        $input = $this->validateRank($request);

        return $this->performInside('msg_rank_created', fn (int $allianceId) => $this->alliances->createRank($allianceId, $input['name'], $input['permissions'] ?? [], (int)auth()->id()));
    }

    public function updateRank(Request $request): JsonResponse
    {
        $input = $this->validateRank($request);
        $rankId = $request->integer('rank_id');

        return $this->performInside('msg_rank_perms_updated', fn (int $allianceId) => $this->alliances->updateRank($allianceId, $rankId, $input['name'], $input['permissions'] ?? [], (int)auth()->id()));
    }

    public function deleteRank(Request $request): JsonResponse
    {
        $rankId = $request->integer('rank_id');

        return $this->performInside('msg_rank_deleted', fn (int $allianceId) => $this->alliances->deleteRank($allianceId, $rankId, (int)auth()->id()));
    }

    public function updateTexts(Request $request): JsonResponse
    {
        $input = $request->validate(array_fill_keys(['internal', 'external', 'application'], 'nullable|string|max:50000'));

        return $this->performInside('msg_texts_updated', fn (int $allianceId) => $this->alliances->updateTexts(
            $allianceId,
            (int)auth()->id(),
            $input['internal'] ?? null,
            $input['external'] ?? null,
            $input['application'] ?? null,
        ));
    }

    /**
     * Changes the tag, the name and the rest of the settings.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $input = $request->validate([
            'tag' => 'required|string|min:3|max:8',
            'name' => 'required|string|min:3|max:30',
            'homepage' => 'nullable|url:http,https|max:255',
            'logo' => 'nullable|url:http,https|max:255',
            'open' => 'required|boolean',
            'founder_title' => 'required|string|max:30',
            'newcomer_title' => 'required|string|max:30',
        ]);

        return $this->performInside('msg_settings_updated', function (int $allianceId) use ($input): void {
            $userId = (int)auth()->id();
            $this->alliances->updateTag($allianceId, $userId, $input['tag']);
            $this->alliances->updateName($allianceId, $userId, $input['name']);
            $this->alliances->updateSettings($allianceId, $userId, [
                'homepage' => $input['homepage'] ?? null,
                'logo_url' => $input['logo'] ?? null,
                'open' => $input['open'],
                'founder_rank_name' => $input['founder_title'],
                'newcomer_rank_name' => $input['newcomer_title'],
            ]);
        });
    }

    /**
     * Sends a message to all members, or to those with certain ranks.
     */
    public function sendCircular(Request $request): JsonResponse
    {
        $input = $request->validate([
            'text' => 'required|string|max:2000',
            'ranks' => 'nullable|array',
            'ranks.*' => 'integer',
        ]);

        return $this->performInside('msg_broadcast_sent', fn (int $allianceId) => $this->alliances->sendBroadcastMessage(
            $allianceId,
            (int)auth()->id(),
            $input['text'],
            empty($input['ranks']) ? ['-1'] : $input['ranks'],
        ));
    }

    /**
     * @return array{name: string, permissions?: array<int, string>|null}
     */
    private function validateRank(Request $request): array
    {
        /** @var array{name: string, permissions?: array<int, string>|null} $input */
        $input = $request->validate([
            'name' => 'required|string|max:30',
            'permissions' => 'nullable|array',
            'permissions.*' => Rule::in(AllianceRank::PERMISSIONS),
        ]);

        return $input;
    }

    /**
     * Runs an order for the alliance of the player.
     *
     * @param Closure(int): mixed $order Receives the id of the alliance
     */
    private function performInside(string $message, Closure $order): JsonResponse
    {
        return $this->perform($message, function () use ($order): void {
            $order(auth()->user()->alliance_id ?? throw new Exception(__('t_ingame.alliance.msg_not_in_alliance')));
        });
    }

    /**
     * Runs an order and reports how it went. The service explains why something is not possible.
     *
     * @param Closure(): mixed $order
     */
    private function perform(string $message, Closure $order): JsonResponse
    {
        try {
            $order();
        } catch (Exception $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 400);
        }

        return response()->json(['success' => true, 'message' => __("t_ingame.alliance.{$message}")]);
    }
}
