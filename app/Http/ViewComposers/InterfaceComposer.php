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
        $view->with([
            'state' => $view->getData()['state'] ?? $this->interface->frame(),
            'interface' => [
                'text' => [...__('t_interface.ui'), 'story' => __('t_story.ui'), 'commander' => __('t_commander.ui'), 'missions' => $this->missions()],
                'menu' => $this->menu->sections($this->player),
                'urls' => [...$this->urls(), 'discord' => config('app.discord_url')],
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
            $this->request->routeIs('messages.*', 'chat.*', 'buddies.*') => 'reports',
            $this->request->routeIs('alliance.*') => 'alliance',
            $this->request->routeIs('market.*', 'merchant.*', 'shop.*', 'premium.*', 'characterclass.*', 'rewards.*') => 'market',
            default => null,
        };
    }

    /**
     * Names of the missions, by type.
     *
     * @return array<int, string>
     */
    private function missions(): array
    {
        return array_map(fn (string $name): string => __("t_ingame.fleet.mission_{$name}"), [
            1 => 'attack', 2 => 'acs_attack', 3 => 'transport', 4 => 'deploy', 5 => 'acs_defend', 6 => 'espionage',
            7 => 'colonise', 8 => 'recycle', 9 => 'destroy_moon', 15 => 'expedition',
        ]);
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
            'market' => 'market.index',
            'exchange' => 'merchant.index',
            'auction' => 'merchant.auction',
            'imports' => 'merchant.imports',
            'scrap' => 'merchant.scrap',
            'campaign' => 'rewards.index',
            'ranking' => 'highscore.index',
            'bases' => 'bases.index',
            'shop' => 'shop.index',
            'officers' => 'premium.index',
            'classes' => 'characterclass.index',
            'production' => 'resources.settings',
            'server' => 'server.index',
            'settings' => 'options.index',
            'confirmEmail' => 'verification.notice',
            'sendConfirmation' => 'verification.send',
            // Orders
            'state' => 'interface.state',
            'introduce' => 'commander.introduce',
            'startGame' => 'commander.finish',
            'home' => 'overview.index',
            'wear' => 'options.look',
            'hire' => 'premium.hire',
            'buyItem' => 'shop.buy',
            'buySupplies' => 'shop.supplies',
            'useItem' => 'shop.use',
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
            'movement' => 'fleet.movement',
            'chat' => 'chat.index',
            'buddies' => 'buddies.index',
            'checkTarget' => 'fleet.dispatch.checktarget',
            'sendFleet' => 'fleet.dispatch.sendfleet',
            'sendQuickFleet' => 'fleet.dispatch.sendminifleet',
            'recall' => 'fleet.dispatch.recallfleet',
            'retreat' => 'fleet.tacticalretreat',
            'jointAttack' => 'fleet.union.create',
            'formations' => 'fleet.templates.store',
            'region' => 'galaxy.ajax',
            'continent' => 'galaxy.continent',
            'donate' => 'installation.donate',
            'fireMissiles' => 'galaxy.missile-attack',
            'radar' => 'phalanx.scan',
            'relocate' => 'planetMove.move',
            'cancelMove' => 'planetMove.cancel',
            'inviteComrade' => 'buddies.sendrequest',
            'findPlayers' => 'buddies.search',
            'ignore' => 'buddies.ignore',
            'unignore' => 'buddies.unignore',
            'deleteReports' => 'messages.delete',
            'thread' => 'chat.thread',
            'write' => 'chat.send',
            'callMerchant' => 'merchant.call',
            'trade' => 'merchant.trade',
            'dismissMerchant' => 'merchant.dismiss',
            'bid' => 'merchant.auction.bid',
            'openContainer' => 'merchant.imports.open',
            'bargain' => 'merchant.scrap.bargain',
            'sellScrap' => 'merchant.scrap.execute',
            'changeMission' => 'rewards.change',
            'claimReward' => 'rewards.claim',
            'collectMission' => 'rewards.collect',
            'storyGuide' => 'rewards.guide',
            'startDrill' => 'rewards.drill',
            'startOfficer' => 'rewards.officer',
            'storySeen' => 'rewards.seen',
            'buyPass' => 'rewards.pass',
            'collectLevel' => 'rewards.level',
            'chooseClass' => 'characterclass.select',
            'leaveClass' => 'characterclass.deselect',
            'setOutput' => 'resources.output',
            'changeName' => 'options.name',
            'changePassword' => 'options.password',
            'setDrones' => 'options.drones',
            'setVacation' => 'options.vacation',
            'searchFor' => 'search.ajax',
            'saveNote' => 'notes.save',
            'deleteNote' => 'notes.delete',
            'rename' => 'planetabandon.rename',
            'startRepairs' => 'facilities.startrepairs',
            'completeRepairs' => 'facilities.completerepairs',
            'scuttle' => 'facilities.burnwreckfield',
            'destroyMissiles' => 'facilities.destroy-rockets',
            'abandon' => 'planetabandon.abandon',
            'hub' => 'jumpgate.index',
            'moveShips' => 'jumpgate.execute',
            'usualHub' => 'jumpgate.setdefaulttarget',
            'depot' => 'alliance-depot.index',
            'supply' => 'alliance-depot.send-supply-rocket',
        ]);
    }
}
