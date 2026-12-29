<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Facades\Date;
use OGame\Models\Alliance;
use OGame\Models\AllianceApplication;
use OGame\Models\AllianceMember;
use OGame\Models\AllianceRank;

/**
 * Describes to the interface the alliance of the player and the others there are.
 */
class AllianceStateService
{
    private const int LIST_LENGTH = 100;

    public function __construct(
        private PlayerService $player,
        private InterfaceStateService $interface,
        private AllianceService $alliances,
        private CommanderStateService $commanders,
        private SettingsService $settings,
    ) {
    }

    /**
     * @param int $visitedId Alliance that a link points to
     * @return array<string, mixed>
     * @throws Exception
     */
    public function page(int $visitedId = 0): array
    {
        $user = $this->player->getUser();
        $own = $user->alliance_id === null ? null : $this->alliances->getAllianceById($user->alliance_id);

        $others = Alliance::with('highscore')->withCount('members')
            ->leftJoin('alliance_highscores', 'alliance_highscores.alliance_id', '=', 'alliances.id')
            ->select('alliances.*')
            ->orderByRaw('alliance_highscores.general_rank IS NULL, alliance_highscores.general_rank, alliances.id')
            ->limit(self::LIST_LENGTH)
            ->get();
        if ($visitedId !== 0 && $others->doesntContain($visitedId)) {
            $others = $others->merge(Alliance::with('highscore')->withCount('members')->whereKey($visitedId)->get());
        }

        $freeAt = $user->alliance_left_at?->copy()->addDays($this->settings->allianceCooldownDays());

        return [
            ...$this->interface->frame(),
            'alliance' => [
                'own' => $own === null ? null : $this->own($own),
                'list' => $others->map($this->summary(...))->values()->all(),
                'visited' => $others->contains($visitedId) ? $visitedId : null,
                'applied' => AllianceApplication::where('user_id', $user->id)->where('status', AllianceApplication::STATUS_PENDING)->pluck('alliance_id')->all(),
                'freeAt' => $freeAt !== null && $freeAt->isAfter(Date::now()) ? (int)$freeAt->timestamp : null,
            ],
        ];
    }

    /**
     * What anybody can see of an alliance.
     *
     * @return array<string, mixed>
     */
    private function summary(Alliance $alliance): array
    {
        return [
            'id' => $alliance->id,
            'tag' => $alliance->alliance_tag,
            'name' => $alliance->alliance_name,
            'logo' => $alliance->logo_url,
            'homepage' => $alliance->homepage_url,
            'text' => $alliance->external_text,
            'applicationText' => $alliance->application_text,
            'open' => $alliance->is_open,
            'members' => $alliance->members_count ?? $alliance->members()->count(),
            'points' => (int)$alliance->highscore?->general,
            'rank' => $alliance->highscore?->general_rank,
        ];
    }

    /**
     * What members can see, depending on their rank.
     *
     * @return array<string, mixed>
     */
    private function own(Alliance $alliance): array
    {
        $member = $this->alliances->getAllianceMember($alliance->id, $this->player->getId());
        $may = fn (string $permission): bool => $member?->hasPermission($permission) ?? false;

        $members = $this->alliances->getAllianceMembers($alliance->id);
        $commanders = $this->commanders->describe($members->pluck('user'), $may(AllianceRank::PERMISSION_SEE_MEMBER_ONLINE_STATUS) ? null : []);

        $applications = $may(AllianceRank::PERMISSION_SEE_APPLICATIONS) ? $this->alliances->getPendingApplications($alliance->id) : collect();
        $applicants = $this->commanders->describe($applications->pluck('user'), []);

        return [
            ...$this->summary($alliance),
            'founded' => (int)$alliance->created_at?->timestamp,
            'internalText' => $alliance->internal_text,
            'founderTitle' => $alliance->founder_rank_name,
            'newcomerTitle' => $alliance->newcomer_rank_name,
            'isFounder' => $member?->isFounder() ?? false,
            'may' => array_values(array_filter(AllianceRank::PERMISSIONS, $may)),
            'ranks' => $alliance->ranks->sortBy('sort_order')->map(fn (AllianceRank $rank): array => [
                'id' => $rank->id,
                'name' => $rank->rank_name,
                'may' => $rank->permissions ?? [],
            ])->values()->all(),
            'team' => $members->map(fn (AllianceMember $entry): array => [
                ...$commanders[$entry->user_id],
                'founder' => $entry->user_id === $alliance->founder_user_id,
                'rankId' => $entry->rank_id,
                'joined' => (int)$entry->joined_at->timestamp,
            ])->values()->all(),
            'applications' => $applications->map(fn (AllianceApplication $application): array => [
                'id' => $application->id,
                'message' => $application->application_message,
                'time' => (int)$application->created_at?->timestamp,
                'commander' => $applicants[$application->user_id],
            ])->values()->all(),
        ];
    }
}
