<?php

namespace OGame\Http\ViewComposers;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use OGame\Services\InterfaceMenuService;
use OGame\Services\InterfaceStateService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;

/**
 * Prepares the frame that surrounds every page: what it shows and where it leads to.
 */
class InterfaceComposer
{
    public function __construct(private Request $request, private PlayerService $player, private SettingsService $settings, private InterfaceStateService $interface, private InterfaceMenuService $menu)
    {
    }

    /**
     * @throws Exception
     */
    public function compose(View $view): void
    {
        // Pages with the old design pass this on from their own layout to the frame.
        if (isset($view->getData()['interface'])) {
            return;
        }

        $view->with([
            'state' => $view->getData()['state'] ?? $this->interface->frame(),
            'interface' => [
                'text' => __('t_interface.ui'),
                'menu' => $this->menu->sections($this->player),
                'urls' => $this->urls(),
                'flash' => $this->request->session()->get('success') ?? $this->request->session()->get('error'),
            ],
            'tab' => $this->tab(),
            'currentPlayer' => $this->player,
            'currentPlanet' => $this->player->planets->current(),
            'settings' => $this->settings,
            'body_id' => $this->request->attributes->get('body_id'),
        ]);
    }

    /**
     * Which of the main screens this page belongs to, if any.
     */
    private function tab(): string|null
    {
        return match (true) {
            $this->request->routeIs('overview.*', 'resources.*', 'facilities.*', 'defense.*', 'shipyard.*', 'research.*') => 'base',
            $this->request->routeIs('galaxy.*') => 'map',
            $this->request->routeIs('fleet.*') => 'fleet',
            $this->request->routeIs('messages.*') => 'reports',
            $this->request->routeIs('alliance.*') => 'alliance',
            $this->request->routeIs('merchant.*') => 'merchant',
            default => null,
        };
    }

    /**
     * Addresses that the interface needs, by the name it uses for them.
     *
     * @return array<string, string>
     */
    private function urls(): array
    {
        return array_map(fn (string $route): string => route($route), [
            // Screens
            'industry' => 'resources.index',
            'harbor' => 'facilities.index',
            'defenses' => 'defense.index',
            'arsenal' => 'shipyard.index',
            'research' => 'research.index',
            'map' => 'galaxy.index',
            'fleet' => 'fleet.index',
            'reports' => 'messages.index',
            'alliance' => 'alliance.index',
            'merchant' => 'merchant.index',
            'ranking' => 'highscore.index',
            'shop' => 'shop.index',
            'officers' => 'premium.index',
            'production' => 'resources.settings',
            // Orders
            'state' => 'interface.state',
            'build' => 'resources.addbuildrequest.post',
            'demolish' => 'resources.downgrade',
            'cancelBuilding' => 'resources.cancelbuildrequest',
            'halveBuilding' => 'facilities.halvebuilding',
            'completeBuilding' => 'facilities.completebuilding',
            'study' => 'research.addbuildrequest.post',
            'cancelResearch' => 'research.cancelbuildrequest',
            'halveResearch' => 'research.halveresearch',
            'buildShips' => 'shipyard.addbuildrequest',
            'buildDefenses' => 'defense.addbuildrequest',
            'halveUnit' => 'shipyard.halveunit',
            'completeUnit' => 'shipyard.completeunit',
            'recall' => 'fleet.dispatch.recallfleet',
            'rename' => 'planetabandon.rename',
            'startRepairs' => 'facilities.startrepairs',
            'completeRepairs' => 'facilities.completerepairs',
            'scuttle' => 'facilities.burnwreckfield',
            'destroyMissiles' => 'facilities.destroy-rockets',
        ]) + [
            'abandon' => route('tool.show', ['tool' => 'abandon']),
            'jumpGate' => route('tool.show', ['tool' => 'jump-gate']),
            'allianceDepot' => route('tool.show', ['tool' => 'alliance-depot']),
        ];
    }
}
