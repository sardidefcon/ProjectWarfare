<?php

namespace OGame\Services;

use Exception;
use OGame\Enums\HighscoreTypeEnum;
use OGame\Models\User;

/**
 * Describes to the interface the ranking of players and alliances.
 */
class RankingStateService
{
    private const int PER_PAGE = 100;

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private HighscoreService $highscores,
        private CommanderStateService $commanders,
    ) {
    }

    /**
     * @param int $page Zero opens the page where the player or their alliance is
     * @param int $soughtId Player or alliance that a link points to, which decides the page
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(bool $ofAlliances = false, int $type = 0, int $page = 0, int $soughtId = 0): array
    {
        $kind = HighscoreTypeEnum::tryFrom($type) ?? HighscoreTypeEnum::general;
        $this->highscores->setHighscoreType($kind->value);

        $ownId = $ofAlliances ? (int)$this->player->getUser()->alliance_id : $this->player->getId();
        $ownRank = $this->rankOf($ownId, $ofAlliances);
        if ($page < 1) {
            $rank = $soughtId === 0 ? $ownRank : $this->rankOf($soughtId, $ofAlliances);
            $page = (int)ceil(($rank ?? 1) / self::PER_PAGE);
        }

        $total = $ofAlliances ? $this->highscores->getHighscoreAllianceAmount() : $this->highscores->getHighscorePlayerAmount();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        return [
            ...$this->interface->frame(),
            'ranking' => [
                'of' => $ofAlliances ? 'alliances' : 'players',
                'kind' => $kind->name,
                'type' => $kind->value,
                'page' => $page,
                'pages' => $pages,
                'total' => $total,
                'ownId' => $ownId ?: null,
                'ownRank' => $ownRank,
                'sought' => $soughtId ?: null,
                'list' => $ofAlliances ? $this->alliances($page) : $this->players($page),
            ],
        ];
    }

    private function rankOf(int $id, bool $isAlliance): int|null
    {
        if ($id === 0) {
            return null;
        }

        return ($isAlliance ? $this->highscores->getHighscoreAllianceRank($id) : $this->highscores->getRankOfPlayer($id)) ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function alliances(int $page): array
    {
        return array_map(fn (array $entry): array => [
            'id' => $entry['id'],
            'position' => $entry['rank'],
            'score' => (int)$entry['points'],
            'tag' => $entry['tag'],
            'name' => $entry['name'],
            'members' => $entry['member_count'],
            'average' => (int)$entry['average_points'],
        ], $this->highscores->getHighscoreAlliances(self::PER_PAGE, $page));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function players(int $page): array
    {
        $entries = $this->highscores->getHighscorePlayers(self::PER_PAGE, $page);
        $commanders = $this->commanders->relate($this->commanders->describe(User::findMany(array_column($entries, 'id')), []), $this->player->getId());

        $list = [];
        foreach ($entries as $entry) {
            $id = $entry['id'];
            // The ranking is kept for a few minutes, in which a player can disappear.
            if (!isset($commanders[$id])) {
                continue;
            }
            $list[] = [
                ...$commanders[$id],
                'position' => $entry['rank'],
                'score' => (int)$entry['points'],
                'ships' => $entry['total_ships'],
            ];
        }

        return $list;
    }
}
