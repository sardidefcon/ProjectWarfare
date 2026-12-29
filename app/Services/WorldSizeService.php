<?php

namespace OGame\Services;

use Illuminate\Support\Facades\DB;

/**
 * Keeps the game data in line with the map when the number of positions per system changes.
 */
class WorldSizeService
{
    /**
     * Returns the highest planet position that is still in use by a planet, a debris field or a fleet.
     *
     * @param int $expeditionPosition The current expedition position, which doesn't count.
     * @return int
     */
    public function highestPositionInUse(int $expeditionPosition): int
    {
        return max(
            (int)DB::table('planets')->max('planet'),
            (int)DB::table('debris_fields')->where('planet', '<', $expeditionPosition)->max('planet'),
            (int)DB::table('fleet_missions')->where('processed', 0)->where('position_to', '<', $expeditionPosition)->max('position_to'),
        );
    }

    /**
     * Moves expedition debris and the expeditions under way to the new expedition position.
     *
     * @param int $from
     * @param int $to
     * @return void
     */
    public function moveExpeditionPosition(int $from, int $to): void
    {
        if ($from === $to) {
            return;
        }

        DB::transaction(function () use ($from, $to) {
            DB::table('debris_fields')->where('planet', $from)->update(['planet' => $to]);
            foreach (['position_from', 'position_to'] as $column) {
                DB::table('fleet_missions')->where('processed', 0)->where($column, $from)->update([$column => $to]);
            }
        });
    }
}
