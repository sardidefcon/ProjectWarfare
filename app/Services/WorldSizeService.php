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
     * Moves what is at sea to its new position: the expeditions, the pirate platforms after them,
     * their debris and the fleets under way.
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
            // The one that moves away first leaves its place to the other.
            foreach ($to > $from ? [1, 0] : [0, 1] as $offset) {
                DB::table('debris_fields')->where('planet', $from + $offset)->update(['planet' => $to + $offset]);
                foreach (['position_from', 'position_to'] as $column) {
                    DB::table('fleet_missions')->where('processed', 0)->where($column, $from + $offset)->update([$column => $to + $offset]);
                }
            }
        });
    }
}
