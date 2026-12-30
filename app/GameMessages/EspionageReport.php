<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;
use OGame\Models\EspionageReport as EspionageReportModel;
use OGame\Models\User;

class EspionageReport extends GameMessage
{
    private EspionageReportModel|null $report = null;

    protected function initialize(): void
    {
        $this->key = 'espionage_report';
        $this->params = [];
        $this->tab = 'fleets';
        $this->subtab = 'espionage';
    }

    /**
     * An empty report takes the place of one that is gone.
     */
    private function report(): EspionageReportModel
    {
        return $this->report ??= EspionageReportModel::find($this->message->espionage_report_id) ?? new EspionageReportModel();
    }

    /**
     * @inheritdoc
     */
    public function getSubject(): string
    {
        return __('Espionage report from :planet', ['planet' => $this->describe($this->target())]);
    }

    /**
     * The report has no text, only figures.
     */
    public function getBody(): string
    {
        return '';
    }

    /**
     * What the drones saw. A section is null when they did not get that far.
     *
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        $report = $this->report();
        $resources = $report->resources ?? [];
        $debris = $report->debris ?? [];

        return [
            'kind' => 'recon',
            'place' => $this->target(),
            'player' => isset($report->player_info['platform_level']) ? __('t_interface.platforms.pirates') : User::find($report->planet_user_id)->username ?? __('Unknown'),
            'playerId' => $report->planet_user_id,
            'stock' => [$resources['metal'] ?? 0, $resources['crystal'] ?? 0, $resources['deuterium'] ?? 0],
            'influence' => $resources['influence'] ?? 0,
            'energy' => $resources['energy'] ?? 0,
            'debris' => [$debris['metal'] ?? 0, $debris['crystal'] ?? 0, $debris['deuterium'] ?? 0],
            'ships' => $this->section($report->ships),
            'defenses' => $this->section($report->defense),
            'buildings' => $this->section($report->buildings),
            'research' => $this->section($report->research),
            'counterChance' => (int)$report->counter_espionage_chance,
        ];
    }

    /**
     * @return array{name: string|null, coordinates: string, type: int}
     */
    private function target(): array
    {
        $report = $this->report();

        return $this->place((int)$report->planet_galaxy, (int)$report->planet_system, (int)$report->planet_position, (int)$report->planet_type, $report->player_info['platform_level'] ?? null);
    }

    /**
     * @param array<string, int>|null $amounts
     * @return array<int, array{object: string, name: string, amount: int}>|null
     */
    private function section(array|null $amounts): array|null
    {
        return $amounts === null ? null : $this->objects($amounts);
    }
}
