<?php

namespace OGame\Services;

use OGame\Models\Alliance;
use OGame\Models\Enums\PlanetType;
use OGame\Models\Planet;
use OGame\Models\User;

/**
 * Looks for players, bases and alliances by a part of their names.
 */
class SearchService
{
    private const int LIMIT = 50;

    public function __construct(private CommanderStateService $commanders)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function players(string $text, int $userId): array
    {
        $users = User::whereLike('username', $this->pattern($text))->orderBy('username')->limit(self::LIMIT)->get();

        return array_values($this->commanders->relate($this->commanders->describe($users, []), $userId));
    }

    /**
     * Bases together with their commanders.
     *
     * @return array<int, array<string, mixed>>
     */
    public function bases(string $text, int $userId): array
    {
        $planets = Planet::whereLike('name', $this->pattern($text))
            ->where('planet_type', PlanetType::Planet->value)
            ->where('destroyed', 0)
            ->whereNotNull('user_id')
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
        $commanders = $this->commanders->relate($this->commanders->describe(User::findMany($planets->pluck('user_id')), []), $userId);

        $bases = [];
        foreach ($planets as $planet) {
            if (isset($commanders[$planet->user_id])) {
                $bases[] = [
                    'id' => $planet->id,
                    'name' => $planet->name,
                    'coordinates' => "{$planet->galaxy}:{$planet->system}:{$planet->planet}",
                    'commander' => $commanders[$planet->user_id],
                ];
            }
        }

        return $bases;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function alliances(string $text): array
    {
        return Alliance::whereAny(['alliance_name', 'alliance_tag'], 'like', $this->pattern($text))
            ->with('highscore')
            ->withCount('members')
            ->orderBy('alliance_name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Alliance $alliance): array => [
                'id' => $alliance->id,
                'tag' => $alliance->alliance_tag,
                'name' => $alliance->alliance_name,
                'members' => (int)$alliance->members_count,
                'points' => (int)$alliance->highscore?->general,
                'rank' => $alliance->highscore?->general_rank,
            ])
            ->all();
    }

    /**
     * The signs that mean "anything" in the database are looked for as they are.
     */
    private function pattern(string $text): string
    {
        return '%' . addcslashes($text, '%_\\') . '%';
    }
}
