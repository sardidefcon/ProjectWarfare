<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use OGame\Models\Enums\PlanetType;
use OGame\Models\FleetMission;
use OGame\Models\Planet;
use OGame\Models\User;

/**
 * Fleet missions of all players, for whoever runs the server.
 */
class AdminMissionService
{
    private const int PER_PAGE = 50;

    /** Colonisation, recycling and expeditions go to places without a base. */
    private const array WITHOUT_TARGET = [7, 8, 15];

    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * How many hours a mission has to be late to count as stuck.
     */
    public function hoursLate(): int
    {
        return (int)$this->settings->get('stuck_missions_min_overdue_hours', 24);
    }

    /**
     * Missions on their way, of all players or of one, together with the players that have any.
     *
     * @return array{missions: array<int, array<string, mixed>>, players: array<int, array{id: int, name: string}>, player: int, page: int, pages: int, total: int}
     */
    public function running(int $userId, int $page): array
    {
        /** @var LengthAwarePaginator<int, FleetMission> $missions */
        $missions = $this->active()
            ->when($userId > 0, fn ($query) => $query->where('user_id', $userId))
            ->orderBy('time_arrival')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'p', max(1, $page));
        $names = $this->names(collect($missions->items()));

        return [
            'missions' => array_map(fn (FleetMission $mission): array => $this->describe($mission, $names), $missions->items()),
            'players' => User::whereIn('id', $this->active()->select('user_id'))
                ->orderBy('username')
                ->get(['id', 'username'])
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->username])
                ->all(),
            'player' => $userId,
            'page' => $missions->currentPage(),
            'pages' => $missions->lastPage(),
            'total' => $missions->total(),
        ];
    }

    /**
     * Missions that should have ended long ago, and whether they can still end the normal way.
     *
     * @return array<int, array<string, mixed>>
     */
    public function stuck(): array
    {
        $missions = $this->active()
            ->where('time_arrival', '<=', now()->subHours($this->hoursLate())->timestamp)
            ->orderBy('time_arrival')
            ->get();

        $names = $this->names($missions);
        $bases = Planet::whereIn('id', [...$missions->pluck('planet_id_from'), ...$missions->pluck('planet_id_to')])->pluck('id')->flip();

        return $missions->map(function (FleetMission $mission) use ($names, $bases): array {
            $status = $this->status($mission, $bases);

            return [
                ...$this->describe($mission, $names),
                'status' => $status,
                'canProcess' => in_array($status, ['ready', 'missing_destination'], true),
            ];
        })->all();
    }

    /**
     * @return Builder<FleetMission>
     */
    private function active(): Builder
    {
        return FleetMission::query()->where('processed', 0)->where('canceled', 0);
    }

    /**
     * @param Collection<int, FleetMission> $missions
     * @return Collection<int, string>
     */
    private function names(Collection $missions): Collection
    {
        return User::whereIn('id', $missions->pluck('user_id')->unique())->pluck('username', 'id');
    }

    /**
     * @param Collection<int, string> $names
     * @return array<string, mixed>
     */
    private function describe(FleetMission $mission, Collection $names): array
    {
        return [
            'id' => $mission->id,
            'type' => $mission->mission_type,
            'returns' => $mission->parent_id !== null,
            'player' => $names->get($mission->user_id),
            'from' => $this->place($mission->galaxy_from, $mission->system_from, $mission->position_from),
            'to' => $this->place($mission->galaxy_to, $mission->system_to, $mission->position_to),
            'arrival' => (int)$mission->time_arrival,
        ];
    }

    private function place(int|null $galaxy, int|null $system, int|null $position): string
    {
        return $galaxy === null ? '–' : "{$galaxy}:{$system}:{$position}";
    }

    /**
     * @param Collection<int, int> $bases ids of the bases that still exist, as keys
     */
    private function status(FleetMission $mission, Collection $bases): string
    {
        $isThere = fn (int|null $type, int|null $id): bool => !in_array($type, [PlanetType::Planet->value, PlanetType::Moon->value], true)
            || ($id !== null && $bases->has($id));
        $destinationExists = $isThere($mission->type_to, $mission->planet_id_to);

        // On the way back only the destination matters.
        if ($mission->parent_id !== null) {
            return $destinationExists ? 'ready' : 'broken_return';
        }

        return match (true) {
            !$isThere($mission->type_from, $mission->planet_id_from) => 'missing_origin',
            !$destinationExists && !in_array($mission->mission_type, self::WITHOUT_TARGET, true) => 'missing_destination',
            default => 'ready',
        };
    }
}
