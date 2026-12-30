<?php

namespace OGame\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use OGame\Models\User;
use stdClass;

/**
 * Looks for players with several accounts and for accounts that are played by a script.
 */
class AccountWatchService
{
    /**
     * Mission types excluded from bot detection to avoid false positives.
     * 6 = Espionage (system scanners send hundreds), 9 = Missile attack (bulk fire, no slot cost).
     *
     * @var array<int>
     */
    private const array EXCLUDED_MISSION_TYPES = [6, 9];

    /** How long results are kept, in seconds, because finding them is expensive. */
    private const int KEPT_FOR = 1800;

    private const string SHARED_KEY = 'bot_detection_shared_ips';

    private const string SUSPECTS_KEY = 'bot_detection_suspects';

    /** Settings with the entries that an administrator put aside. */
    private const string DISMISSED_IPS = 'dismissed_shared_ip_groups';

    private const string DISMISSED_SUSPECTS = 'dismissed_bot_suspect_ids';

    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * Accounts that share an address, without those that were dismissed.
     *
     * @return array<int, array{ip: string, type: string, users: array<int, array<string, mixed>>, missions: array<int, array<string, mixed>>, transfers: array<int, array{from: string, to: string, total: int, count: int}>}>
     */
    public function sharedAddresses(): array
    {
        // Only plain values in the cache: the accounts themselves are always read again.
        /** @var array<string, array{ip: string, type: string, user_ids: array<int>, missions: array<int, array<string, mixed>>}> $groups */
        $groups = Cache::remember(self::SHARED_KEY, self::KEPT_FOR, fn (): array => $this->findSharedAddresses());
        $users = User::whereIn('id', array_merge([], ...array_column($groups, 'user_ids')))->get()->keyBy('id');
        $dismissed = $this->dismissed(self::DISMISSED_IPS);

        return array_values(array_map(fn (array $group): array => [
            'ip' => $group['ip'],
            'type' => $group['type'],
            'users' => $users->only($group['user_ids'])->map(fn (User $user): array => $this->describe($user))->values()->all(),
            'missions' => $group['missions'],
            'transfers' => $this->transfers($group['missions']),
        ], array_filter($groups, fn (array $group): bool => !in_array($group['ip'], $dismissed, true))));
    }

    /**
     * Accounts that behave like a script, without those that were dismissed. The most suspicious come first.
     *
     * @return array<int, array{user: array<string, mixed>, signals: array<string, mixed>}>
     */
    public function suspects(): array
    {
        /** @var array<int, array{signals: array<string, mixed>}> $signals */
        $signals = Cache::remember(self::SUSPECTS_KEY, self::KEPT_FOR, fn (): array => $this->signals($this->settings()));

        return User::whereIn('id', array_keys($signals))
            ->whereNotIn('id', $this->dismissed(self::DISMISSED_SUSPECTS))
            ->get()
            ->map(fn (User $user): array => ['user' => $this->describe($user), 'signals' => $signals[$user->id]['signals']])
            ->sortByDesc(fn (array $suspect): int => count($suspect['signals']))
            ->values()
            ->all();
    }

    /**
     * How many entries were put aside.
     */
    public function dismissedCount(): int
    {
        return count($this->dismissed(self::DISMISSED_IPS)) + count($this->dismissed(self::DISMISSED_SUSPECTS));
    }

    /**
     * Puts an address or an account aside, so that it does not show up again. Results stay in the cache.
     */
    public function dismiss(bool $isAddress, string $value): void
    {
        $key = $isAddress ? self::DISMISSED_IPS : self::DISMISSED_SUSPECTS;
        $this->settings->set($key, (string)json_encode(array_values(array_unique([...$this->dismissed($key), $isAddress ? $value : (int)$value]))));
    }

    /**
     * Looks for everything again the next time.
     */
    public function forget(): void
    {
        Cache::forget(self::SUSPECTS_KEY);
        Cache::forget(self::SHARED_KEY);
    }

    /**
     * @return array<int, string|int>
     */
    private function dismissed(string $key): array
    {
        return json_decode((string)$this->settings->get($key, '[]'), true) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->username,
            'email' => $user->email,
            'since' => $user->created_at?->timestamp,
            'seen' => $user->time ? (int)$user->time : null,
            'admin' => $user->hasRole('admin'),
            'banned' => $user->isBanned(),
        ];
    }

    /**
     * Groups of 2 to 10 accounts with the same address. Larger ones are likely shared infrastructure,
     * such as VPNs or university networks.
     *
     * @return array<string, array{ip: string, type: string, user_ids: array<int>, missions: array<int, array<string, mixed>>}>
     */
    private function findSharedAddresses(): array
    {
        $groups = [];
        foreach (['last_ip', 'register_ip'] as $type) {
            $addresses = DB::table('users')
                ->whereNotNull($type)
                ->groupBy($type)
                ->havingRaw('COUNT(*) > 1 AND COUNT(*) <= 10')
                ->pluck($type);

            foreach ($addresses as $ip) {
                if (!isset($groups[$ip])) {
                    $userIds = User::where($type, $ip)->pluck('id')->all();
                    $groups[$ip] = [
                        'ip' => $ip,
                        'type' => $type,
                        'user_ids' => $userIds,
                        'missions' => $this->getCrossAccountMissions($userIds)->map(fn (stdClass $mission): array => (array)$mission)->all(),
                    ];
                }
            }
        }

        return $groups;
    }

    /**
     * What was transported in each direction, to bring one-sided deliveries to light.
     *
     * @param array<int, array<string, mixed>> $missions
     * @return array<int, array{from: string, to: string, total: int, count: int}>
     */
    private function transfers(array $missions): array
    {
        $transfers = [];
        foreach ($missions as $mission) {
            if ($mission['mission_type'] === 3) {
                $key = $mission['sender_username'] . ' ' . $mission['target_username'];
                $transfers[$key] ??= ['from' => $mission['sender_username'], 'to' => $mission['target_username'], 'total' => 0, 'count' => 0];
                $transfers[$key]['total'] += (int)($mission['metal'] + $mission['crystal'] + $mission['deuterium']);
                $transfers[$key]['count']++;
            }
        }

        return array_values($transfers);
    }

    /**
     * Returns the current bot detection settings with their defaults.
     *
     * @return array<string, int>
     */
    public function settings(): array
    {
        return [
            'lookback_days'                   => (int) $this->settings->get('bot_detection_lookback_days', 7),
            'active_hours'                    => (int) $this->settings->get('bot_detection_active_hours', 18),
            'missions_per_slot_per_day'       => (int) $this->settings->get('bot_detection_missions_per_slot_per_day', 18),
            'min_missions_floor'              => (int) $this->settings->get('bot_detection_min_missions_floor', 50),
            'expedition_gap_seconds'          => (int) $this->settings->get('bot_detection_expedition_gap_seconds', 10),
            'expedition_min_occurrences'      => (int) $this->settings->get('bot_detection_expedition_min_occurrences', 5),
            'attack_reaction_seconds'         => (int) $this->settings->get('bot_detection_attack_reaction_seconds', 10),
            'attack_reaction_min_occurrences' => (int) $this->settings->get('bot_detection_attack_reaction_min_occurrences', 1),
        ];
    }

    /**
     * Merges all three bot-detection signals into an array keyed by user ID.
     * Returns only primitive/scalar data — no Eloquent models — so the result
     * is safe to serialize into the cache.
     *
     * @param array<string, int> $settings
     * @return array<int, array{signals: array<string, mixed>}>
     */
    private function signals(array $settings): array
    {
        $byUserId = [];

        foreach ($this->getRoundTheClockSuspects($settings) as $row) {
            $byUserId[$row->user_id]['signals']['round_the_clock'] = [
                'active_hours'              => $row->active_hours,
                'missions_per_slot_per_day' => round($row->missions_per_slot_per_day, 1),
                'mission_count'             => $row->mission_count,
            ];
        }

        foreach ($this->getInstantExpeditionRedispatch($settings) as $row) {
            $byUserId[$row->user_id]['signals']['instant_expedition'] = [
                'occurrences' => $row->occurrences,
            ];
        }

        foreach ($this->getInstantFleetSaveAfterAttack($settings) as $row) {
            $byUserId[$row->user_id]['signals']['instant_attack_reaction'] = [
                'occurrences' => $row->occurrences,
            ];
        }

        return $byUserId;
    }

    /**
     * Signal 1 — Round-the-clock activity.
     *
     * Flags players who span many distinct hours of the day AND exceed a per-slot
     * mission rate, with a minimum floor to protect early-universe players.
     * Espionage (6) and missile attacks (9) are excluded.
     *
     * @param array<string, int> $settings
     * @return Collection<int, stdClass>
     */
    private function getRoundTheClockSuspects(array $settings): Collection
    {
        $cutoff     = now()->subDays($settings['lookback_days'])->timestamp;
        $floorMissions = $settings['min_missions_floor'];
        $activeHoursThreshold = $settings['active_hours'];
        $rateThreshold = $settings['missions_per_slot_per_day'];
        $lookbackDays = $settings['lookback_days'];

        return DB::table('fleet_missions')
            ->join('users_tech', 'fleet_missions.user_id', '=', 'users_tech.user_id')
            ->where('fleet_missions.time_departure', '>', $cutoff)
            ->where('fleet_missions.canceled', 0)
            ->whereNotIn('fleet_missions.mission_type', self::EXCLUDED_MISSION_TYPES)
            ->groupBy('fleet_missions.user_id', 'users_tech.computer_technology')
            ->havingRaw('COUNT(DISTINCT FLOOR(fleet_missions.time_departure % 86400 / 3600)) >= ?', [$activeHoursThreshold])
            ->havingRaw('COUNT(*) >= ?', [$floorMissions])
            ->havingRaw('COUNT(*) / (? * (COALESCE(users_tech.computer_technology, 0) + 1)) >= ?', [$lookbackDays, $rateThreshold])
            ->select([
                'fleet_missions.user_id',
                DB::raw('COUNT(*) as mission_count'),
                DB::raw('COUNT(DISTINCT FLOOR(fleet_missions.time_departure % 86400 / 3600)) as active_hours'),
                DB::raw('COALESCE(users_tech.computer_technology, 0) + 1 as fleet_slots'),
                DB::raw("COUNT(*) / ({$lookbackDays} * (COALESCE(users_tech.computer_technology, 0) + 1)) as missions_per_slot_per_day"),
            ])
            ->orderByDesc('active_hours')
            ->get();
    }

    /**
     * Signal 2 — Instant expedition re-dispatch.
     *
     * Finds players who re-dispatched an expedition within N seconds of a previous
     * expedition returning to the same planet. Physically impossible via the web UI.
     *
     * @param array<string, int> $settings
     * @return Collection<int, stdClass>
     */
    private function getInstantExpeditionRedispatch(array $settings): Collection
    {
        $cutoff     = now()->subDays($settings['lookback_days'])->timestamp;
        $gapSeconds = $settings['expedition_gap_seconds'];
        $minOccurrences = $settings['expedition_min_occurrences'];

        $rows = DB::table('fleet_missions as fm_return')
            ->join('fleet_missions as fm_next', function ($join) use ($gapSeconds) {
                $join->on('fm_next.user_id', '=', 'fm_return.user_id')
                    ->on('fm_next.planet_id_from', '=', 'fm_return.planet_id_to')
                    ->where('fm_next.mission_type', '=', 15)
                    ->whereNull('fm_next.parent_id')
                    ->where('fm_next.canceled', '=', 0)
                    ->whereRaw('fm_next.time_departure > fm_return.time_arrival')
                    ->whereRaw('fm_next.time_departure - fm_return.time_arrival <= ?', [$gapSeconds]);
            })
            ->where('fm_return.mission_type', 15)
            ->whereNotNull('fm_return.parent_id')
            ->where('fm_return.canceled', 0)
            ->where('fm_return.time_arrival', '>', $cutoff)
            ->groupBy('fm_return.user_id')
            ->havingRaw('COUNT(*) >= ?', [$minOccurrences])
            ->select([
                'fm_return.user_id',
                DB::raw('COUNT(*) as occurrences'),
            ])
            ->get();

        return $rows;
    }

    /**
     * Signal 3 — Instant fleet-save after incoming attack.
     *
     * Finds players who dispatched a fleet within N seconds of an attack being sent
     * against their planet. Sub-10-second reactions are impossible without a script
     * watching the API. Espionage (6) and missile attacks (9) are excluded from the
     * defender response to avoid false positives.
     *
     * @param array<string, int> $settings
     * @return Collection<int, stdClass>
     */
    private function getInstantFleetSaveAfterAttack(array $settings): Collection
    {
        $cutoff     = now()->subDays($settings['lookback_days'])->timestamp;
        $gapSeconds = $settings['attack_reaction_seconds'];
        $minOccurrences = $settings['attack_reaction_min_occurrences'];

        $rows = DB::table('fleet_missions as attack')
            ->join('planets', 'attack.planet_id_to', '=', 'planets.id')
            ->join('fleet_missions as response', function ($join) use ($gapSeconds) {
                $join->on('response.user_id', '=', 'planets.user_id')
                    ->where('response.canceled', '=', 0)
                    ->whereNull('response.parent_id')
                    ->whereNotIn('response.mission_type', self::EXCLUDED_MISSION_TYPES)
                    ->whereRaw('response.time_departure >= attack.time_departure')
                    ->whereRaw('response.time_departure - attack.time_departure <= ?', [$gapSeconds]);
            })
            ->where('attack.mission_type', 1)
            ->where('attack.canceled', 0)
            ->where('attack.time_departure', '>', $cutoff)
            ->groupBy('planets.user_id')
            ->havingRaw('COUNT(*) >= ?', [$minOccurrences])
            ->select([
                'planets.user_id',
                DB::raw('COUNT(*) as occurrences'),
            ])
            ->get();

        return $rows;
    }

    /**
     * Returns fleet missions sent between accounts in the same IP group.
     * Mission types: 1=Attack, 3=Transport, 6=Espionage.
     *
     * @param array<int> $userIds
     * @return Collection<int, stdClass>
     */
    private function getCrossAccountMissions(array $userIds): Collection
    {
        if (count($userIds) < 2) {
            return collect();
        }

        return DB::table('fleet_missions')
            ->join('planets as p_to', 'fleet_missions.planet_id_to', '=', 'p_to.id')
            ->join('users as sender', 'fleet_missions.user_id', '=', 'sender.id')
            ->join('users as target', 'p_to.user_id', '=', 'target.id')
            ->whereIn('fleet_missions.user_id', $userIds)
            ->whereIn('p_to.user_id', $userIds)
            ->whereColumn('fleet_missions.user_id', '!=', 'p_to.user_id')
            ->whereIn('fleet_missions.mission_type', [1, 3, 6])
            ->where('fleet_missions.canceled', 0)
            ->select([
                'fleet_missions.id',
                'fleet_missions.mission_type',
                'fleet_missions.time_departure',
                'fleet_missions.metal',
                'fleet_missions.crystal',
                'fleet_missions.deuterium',
                'sender.username as sender_username',
                'target.username as target_username',
            ])
            ->orderBy('fleet_missions.time_departure', 'desc')
            ->limit(20)
            ->get();
    }
}
