<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

/**
 * Message sent to attacker after launching missiles
 */
class MissileAttackReport extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'missile_attack_report';
        $this->params = [
            'origin_planet_id',
            'origin_planet_name',
            'origin_planet_coords',
            'target_planet_id',
            'target_planet_name',
            'target_coords',
            'target_type',
            'missiles_sent',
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
        $sent = (int)($params['missiles_sent'] ?? 0);
        $intercepted = (int)($params['missiles_intercepted'] ?? 0);
        $origin = $this->base((int)($params['origin_planet_id'] ?? 0), $params['origin_planet_name'] ?? __('Unknown'), $params['origin_planet_coords'] ?? '');
        $target = $this->base((int)($params['target_planet_id'] ?? 0), $params['target_planet_name'] ?? __('Unknown'), $params['target_coords'] ?? '');

        return implode("\n", [
            __($sent === 1 ? 't_messages.missiles.sent_one' : 't_messages.missiles.sent', ['count' => $sent, 'from' => $origin, 'to' => $target]),
            '',
            ...($intercepted > 0 ? [__('t_messages.missiles.intercepted', ['count' => $intercepted]), ''] : []),
            ...$this->defensesHit(),
        ]);
    }
}
