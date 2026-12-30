<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

/**
 * Message sent to defender after being attacked by missiles
 */
class MissileDefenseReport extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'missile_defense_report';
        $this->params = [
            'attacker_name',
            'planet_id',
            'planet_name',
            'planet_coords',
            'missiles_incoming',
            'missiles_intercepted',
            'missiles_hit',
            'defenses_destroyed'
            // Note: defenses_data is not in params because it's only used in custom getBody() method
        ];
        $this->tab = 'fleets';
        $this->subtab = 'combat_reports';
    }

    /**
     * @inheritdoc
     */
    public function getBody(): string
    {
        $params = $this->message->params ?? [];
        $attacker = $params['attacker_name'] ?? __('Unknown');
        $incoming = (int)($params['missiles_incoming'] ?? 0);
        $intercepted = (int)($params['missiles_intercepted'] ?? 0);
        $base = $this->base((int)($params['planet_id'] ?? 0), $params['planet_name'] ?? __('Unknown'), $params['planet_coords'] ?? '');

        return implode("\n", [
            __('t_messages.missiles.received', ['base' => $base, 'player' => $attacker]),
            '',
            __('t_messages.missiles.incoming', ['count' => $incoming]),
            ...($intercepted > 0 ? [__('t_messages.missiles.intercepted', ['count' => $intercepted])] : []),
            '',
            ...$this->defensesHit(),
        ]);
    }
}
