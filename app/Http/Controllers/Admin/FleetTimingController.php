<?php

namespace OGame\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use OGame\Http\Controllers\OGameController;
use OGame\Models\FleetMission;
use OGame\Services\AdminStateService;

class FleetTimingController extends OGameController
{
    /**
     * Shows the fleets on their way, of all players or of one.
     *
     * @throws Exception
     */
    public function index(AdminStateService $state, Request $request): View
    {
        return view('ingame.base')->with(['page' => 'admin', 'screen' => 'fleets', 'state' => $state->page('fleets', $request->integer('user_id'), $request->integer('p', 1))]);
    }

    /**
     * Fast-forwards a single mission to arrive immediately.
     */
    public function fastForward(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mission_id' => 'required|integer|min:1',
        ]);

        /** @var FleetMission $mission */
        $mission = FleetMission::where('id', $validated['mission_id'])
            ->where('processed', 0)
            ->where('canceled', 0)
            ->firstOrFail();

        $mission->time_arrival = (int) Date::now()->timestamp - 1;
        $mission->time_holding = 0;
        $mission->save();

        return redirect()->back()->with('success', __('t_admin.done.arrived', ['id' => $mission->id]));
    }

    /**
     * Fast-forwards all active missions to arrive immediately (optionally filtered by user).
     */
    public function fastForwardAll(Request $request): RedirectResponse
    {
        $request->validate([
            'user_id' => 'sometimes|nullable|integer|min:1',
        ]);

        $query = FleetMission::where('processed', 0)->where('canceled', 0);

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $now   = (int) Date::now()->timestamp - 1;
        $count = $query->update(['time_arrival' => $now, 'time_holding' => 0]);

        return redirect()->back()->with('success', trans_choice('t_admin.done.all_arrived', $count));
    }

    /**
     * Reduces the arrival time of a single mission by a given number of minutes.
     */
    public function reduceTime(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mission_id' => 'required|integer|min:1',
            'minutes'    => 'required|integer|min:1|max:10000',
        ], [], __('t_admin.fields'));

        /** @var FleetMission $mission */
        $mission = FleetMission::where('id', $validated['mission_id'])
            ->where('processed', 0)
            ->where('canceled', 0)
            ->firstOrFail();

        $reduction  = $validated['minutes'] * 60;
        $newArrival = (int) $mission->time_arrival - $reduction;

        // Don't go past "now" — clamp to now-1 so the scheduler picks it up immediately
        $mission->time_arrival = max($newArrival, (int) Date::now()->timestamp - 1);
        if ($newArrival <= Date::now()->timestamp) {
            $mission->time_holding = 0;
        }
        $mission->save();

        return redirect()->back()->with('success', __('t_admin.done.hurried', ['id' => $mission->id, 'minutes' => $validated['minutes']]));
    }
}
