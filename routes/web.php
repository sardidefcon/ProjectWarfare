<?php

use Illuminate\Support\Facades\Route;
use OGame\Http\Controllers\Admin\DeveloperShortcutsController;
use OGame\Http\Controllers\Admin\FleetTimingController;
use OGame\Http\Controllers\Admin\RulesController as AdminRulesController;
use OGame\Http\Controllers\Admin\ServerAdministrationController;
use OGame\Http\Controllers\Admin\ServerSettingsController as AdminServerSettingsController;
use OGame\Http\Controllers\AllianceController;
use OGame\Http\Controllers\AllianceDepotController;
use OGame\Http\Controllers\BasesController;
use OGame\Http\Controllers\BuddiesController;
use OGame\Http\Controllers\CharacterClassController;
use OGame\Http\Controllers\ChatController;
use OGame\Http\Controllers\CommanderController;
use OGame\Http\Controllers\DefenseController;
use OGame\Http\Controllers\EmailController;
use OGame\Http\Controllers\FacilitiesController;
use OGame\Http\Controllers\FleetController;
use OGame\Http\Controllers\FleetEventsController;
use OGame\Http\Controllers\GalaxyController;
use OGame\Http\Controllers\HighscoreController;
use OGame\Http\Controllers\InterfaceController;
use OGame\Http\Controllers\JumpGateController;
use OGame\Http\Controllers\LanguageController;
use OGame\Http\Controllers\MarketController;
use OGame\Http\Controllers\MerchantController;
use OGame\Http\Controllers\MessagesController;
use OGame\Http\Controllers\NotesController;
use OGame\Http\Controllers\OptionsController;
use OGame\Http\Controllers\OverviewController;
use OGame\Http\Controllers\PhalanxController;
use OGame\Http\Controllers\PlanetAbandonController;
use OGame\Http\Controllers\PlanetMoveController;
use OGame\Http\Controllers\PremiumController;
use OGame\Http\Controllers\ResearchController;
use OGame\Http\Controllers\ResourcesController;
use OGame\Http\Controllers\RewardsController;
use OGame\Http\Controllers\RulesController;
use OGame\Http\Controllers\SearchController;
use OGame\Http\Controllers\ServerSettingsController;
use OGame\Http\Controllers\ShipyardController;
use OGame\Http\Controllers\ShopController;
use OGame\Http\Controllers\TechtreeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::redirect('/', '/overview', 301);

// Language switcher — accessible to both guests and authenticated users.
Route::get('/lang/{lang}', [LanguageController::class, 'switchLang'])->name('language.switch');

// Public AJAX endpoints (no auth required).
Route::get('/ajax/main/rules', [RulesController::class, 'ajaxRules'])->name('rules.ajax');
Route::get('/ajax/main/legal', [RulesController::class, 'ajaxLegal'])->name('legal.ajax');
Route::get('/ajax/main/privacy-policy', [RulesController::class, 'ajaxPrivacyPolicy'])->name('privacypolicy.ajax');
Route::get('/ajax/main/terms', [RulesController::class, 'ajaxTerms'])->name('terms.ajax');
Route::get('/ajax/main/contact', [RulesController::class, 'ajaxContact'])->name('contact.ajax');

// A wrong address can be corrected as long as it is not confirmed.
Route::post('/email/change', [EmailController::class, 'change'])->middleware(['auth', 'banned', 'throttle:6,1'])->name('email.change');

// Group: all logged in pages:
Route::middleware(['auth', 'banned', 'confirmed', 'oneorder', 'globalgame', 'locale', 'firstlogin'])->group(function () {
    // Overview
    Route::get('/overview', [OverviewController::class, 'index'])->name('overview.index');

    // Interface
    Route::get('/ajax/interface', [InterfaceController::class, 'state'])->name('interface.state');

    // Resources
    Route::get('/resources', [ResourcesController::class, 'index'])->name('resources.index');
    Route::get('/resources/settings', [ResourcesController::class, 'settings'])->name('resources.settings');
    Route::post('/resources/settings', [ResourcesController::class, 'setOutput'])->name('resources.output');
    Route::get('/ajax/resources', [ResourcesController::class, 'ajax'])->name('resources.ajax');
    Route::get('/resources/add-buildrequest', [ResourcesController::class, 'addBuildRequest'])->name('resources.addbuildrequest');
    Route::post('/resources/add-buildrequest', [ResourcesController::class, 'addBuildRequest'])->name('resources.addbuildrequest.post');
    Route::post('/resources/downgrade', [ResourcesController::class, 'downgradeBuildRequest'])->name('resources.downgrade');
    Route::post('/resources/cancel-buildrequest', [ResourcesController::class, 'cancelBuildRequest'])->name('resources.cancelbuildrequest');

    // Facilities
    Route::get('/facilities', [FacilitiesController::class, 'index'])->name('facilities.index');
    Route::get('/ajax/facilities', [FacilitiesController::class, 'ajax'])->name('facilities.ajax');
    Route::get('/facilities/add-buildrequest', [FacilitiesController::class, 'addBuildRequest'])->name('facilities.addbuildrequest');
    Route::post('/facilities/add-buildrequest', [FacilitiesController::class, 'addBuildRequest'])->name('facilities.addbuildrequest.post');
    Route::post('/facilities/downgrade', [FacilitiesController::class, 'downgradeBuildRequest'])->name('facilities.downgrade');
    Route::post('/facilities/cancel-buildrequest', [FacilitiesController::class, 'cancelBuildRequest'])->name('facilities.cancelbuildrequest');
    Route::post('/ajax/facilities/halve-building', [FacilitiesController::class, 'halveBuilding'])->name('facilities.halvebuilding');
    Route::post('/ajax/facilities/complete-building', [FacilitiesController::class, 'completeBuilding'])->name('facilities.completebuilding');
    Route::post('/ajax/facilities/start-repairs', [FacilitiesController::class, 'startRepairs'])->name('facilities.startrepairs');
    Route::post('/ajax/facilities/complete-repairs', [FacilitiesController::class, 'completeRepairs'])->name('facilities.completerepairs');
    Route::post('/ajax/facilities/burn-wreck-field', [FacilitiesController::class, 'burnWreckField'])->name('facilities.burnwreckfield');
    Route::get('/ajax/facilities/wreck-field-status', [FacilitiesController::class, 'getWreckFieldStatus'])->name('facilities.wreckfieldstatus');
    Route::post('/ajax/facilities/destroy-rockets', [FacilitiesController::class, 'destroyRockets'])->name('facilities.destroy-rockets');

    // Research
    Route::get('/research', [ResearchController::class, 'index'])->name('research.index');
    Route::get('/ajax/research', [ResearchController::class, 'ajax'])->name('research.ajax');
    Route::get('/research/add-buildrequest', [ResearchController::class, 'addBuildRequest'])->name('research.addbuildrequest');
    Route::post('/research/add-buildrequest', [ResearchController::class, 'addBuildRequest'])->name('research.addbuildrequest.post');
    Route::post('/research/cancel-buildrequest', [ResearchController::class, 'cancelBuildRequest'])->name('research.cancelbuildrequest');
    Route::post('/ajax/research/halve-research', [ResearchController::class, 'halveResearch'])->name('research.halveresearch');

    // Shipyard
    Route::get('/shipyard', [ShipyardController::class, 'index'])->name('shipyard.index');
    Route::get('/ajax/shipyard', [ShipyardController::class, 'ajax'])->name('shipyard.ajax');
    Route::post('/shipyard/add-buildrequest', [ShipyardController::class, 'addBuildRequest'])->name('shipyard.addbuildrequest');
    Route::post('/ajax/shipyard/halve-unit', [ShipyardController::class, 'halveUnit'])->name('shipyard.halveunit');
    Route::post('/ajax/shipyard/complete-unit', [ShipyardController::class, 'completeUnit'])->name('shipyard.completeunit');

    // Defense
    Route::get('/defense', [DefenseController::class, 'index'])->name('defense.index');
    Route::get('/ajax/defense', [DefenseController::class, 'ajax'])->name('defense.ajax');
    Route::post('/defense/add-buildrequest', [DefenseController::class, 'addBuildRequest'])->name('defense.addbuildrequest');

    // Techtree
    Route::get('/ajax/techtree', [TechtreeController::class, 'ajax'])->name('techtree.ajax');

    // Fleet
    Route::get('/fleet', [FleetController::class, 'index'])->name('fleet.index');
    Route::get('/fleet/movement', [FleetController::class, 'movement'])->name('fleet.movement');

    Route::post('/ajax/fleet/dispatch/check-target', [FleetController::class, 'dispatchCheckTarget'])->name('fleet.dispatch.checktarget');
    Route::post('/ajax/fleet/dispatch/send-fleet', [FleetController::class, 'dispatchSendFleet'])->name('fleet.dispatch.sendfleet');
    Route::post('/ajax/fleet/dispatch/send-mini-fleet', [FleetController::class, 'dispatchSendMiniFleet'])->name('fleet.dispatch.sendminifleet');
    Route::post('/ajax/fleet/dispatch/recall-fleet', [FleetController::class, 'dispatchRecallFleet'])->name('fleet.dispatch.recallfleet');
    Route::post('/ajax/fleet/tactical-retreat', [FleetController::class, 'updateTacticalRetreat'])->name('fleet.tacticalretreat');

    // ACS Fleet Unions
    Route::post('/ajax/fleet/union/create', [FleetController::class, 'createUnion'])->name('fleet.union.create');
    Route::post('/ajax/fleet/union/join', [FleetController::class, 'joinUnion'])->name('fleet.union.join');
    Route::get('/ajax/fleet/union/available', [FleetController::class, 'getAvailableUnions'])->name('fleet.union.available');

    // Fleet Templates (Standard Fleets)
    Route::get('/ajax/fleet/templates', [FleetController::class, 'getTemplates'])->name('fleet.templates.index');
    Route::post('/ajax/fleet/templates', [FleetController::class, 'saveTemplate'])->name('fleet.templates.store');
    Route::delete('/ajax/fleet/templates/{id}', [FleetController::class, 'deleteTemplate'])->name('fleet.templates.delete');

    Route::get('/ajax/fleet/eventbox/fetch', [FleetEventsController::class, 'fetchEventBox'])->name('fleet.eventbox.fetch');
    Route::get('/ajax/fleet/eventlist/fetch', [FleetEventsController::class, 'fetchEventList'])->name('fleet.eventlist.fetch');
    Route::post('/ajax/fleet/eventlist/checkevents', [FleetEventsController::class, 'checkEvents'])->name('fleet.eventlist.checkevents');

    // Galaxy
    Route::get('/galaxy', [GalaxyController::class, 'index'])->name('galaxy.index');
    Route::post('/ajax/galaxy', [GalaxyController::class, 'ajax'])->name('galaxy.ajax');
    Route::get('/ajax/continent', [GalaxyController::class, 'continent'])->name('galaxy.continent');
    Route::post('/ajax/installation/donate', [GalaxyController::class, 'donate'])->name('installation.donate');
    Route::post('/ajax/galaxy/missile-attack', [GalaxyController::class, 'missileAttack'])->name('galaxy.missile-attack');

    // Phalanx
    Route::post('/ajax/phalanx/scan', [PhalanxController::class, 'scan'])->name('phalanx.scan');

    // Jump Gate
    Route::get('/hub', [JumpGateController::class, 'index'])->name('jumpgate.index');
    Route::post('/ajax/jumpgate/execute', [JumpGateController::class, 'executeJump'])->name('jumpgate.execute');
    Route::post('/ajax/jumpgate/set-default-target', [JumpGateController::class, 'setDefaultTarget'])->name('jumpgate.setdefaulttarget');

    // Alliance Depot
    Route::get('/depot', [AllianceDepotController::class, 'index'])->name('alliance-depot.index');
    Route::post('/ajax/alliance-depot/send-supply-rocket', [AllianceDepotController::class, 'sendSupplyRocket'])->name('alliance-depot.send-supply-rocket');

    // Messages
    Route::get('/messages', [MessagesController::class, 'index'])->name('messages.index');
    Route::post('/messages/delete', [MessagesController::class, 'delete'])->name('messages.delete');

    // Misc
    Route::get('/market', [MarketController::class, 'index'])->name('market.index');
    Route::get('/merchant', [MerchantController::class, 'index'])->name('merchant.index');
    Route::post('/merchant/call', [MerchantController::class, 'callMerchant'])->name('merchant.call');
    Route::post('/merchant/trade', [MerchantController::class, 'executeTrade'])->name('merchant.trade');
    Route::post('/merchant/dismiss', [MerchantController::class, 'dismissMerchant'])->name('merchant.dismiss');
    Route::get('/merchant/auction', [MerchantController::class, 'auction'])->name('merchant.auction');
    Route::post('/merchant/auction/bid', [MerchantController::class, 'bid'])->name('merchant.auction.bid');
    Route::get('/merchant/imports', [MerchantController::class, 'imports'])->name('merchant.imports');
    Route::post('/merchant/imports/open', [MerchantController::class, 'openContainer'])->name('merchant.imports.open');
    Route::get('/merchant/scrap', [MerchantController::class, 'scrap'])->name('merchant.scrap');
    Route::post('/merchant/scrap/bargain', [MerchantController::class, 'scrapBargain'])->name('merchant.scrap.bargain');
    Route::post('/merchant/scrap/execute', [MerchantController::class, 'scrapExecute'])->name('merchant.scrap.execute');

    Route::get('/alliance', [AllianceController::class, 'index'])->name('alliance.index');
    Route::get('/alliance/apply/{alliance_id}', [AllianceController::class, 'show'])->name('alliance.application.form');
    Route::get('/alliance/info/{alliance_id}', [AllianceController::class, 'show'])->name('alliance.info');
    Route::post('/alliance/store', [AllianceController::class, 'store'])->name('alliance.store');
    Route::post('/alliance/apply', [AllianceController::class, 'apply'])->name('alliance.apply');
    Route::post('/alliance/leave', [AllianceController::class, 'leave'])->name('alliance.leave');
    Route::post('/alliance/disband', [AllianceController::class, 'disband'])->name('alliance.disband');
    Route::post('/alliance/applications/accept', [AllianceController::class, 'acceptApplication'])->name('alliance.applications.accept');
    Route::post('/alliance/applications/reject', [AllianceController::class, 'rejectApplication'])->name('alliance.applications.reject');
    Route::post('/alliance/members/kick', [AllianceController::class, 'kickMember'])->name('alliance.members.kick');
    Route::post('/alliance/members/assign-rank', [AllianceController::class, 'assignRank'])->name('alliance.members.assign-rank');
    Route::post('/alliance/ranks/create', [AllianceController::class, 'createRank'])->name('alliance.ranks.create');
    Route::post('/alliance/ranks/update', [AllianceController::class, 'updateRank'])->name('alliance.ranks.update');
    Route::post('/alliance/ranks/delete', [AllianceController::class, 'deleteRank'])->name('alliance.ranks.delete');
    Route::post('/alliance/texts', [AllianceController::class, 'updateTexts'])->name('alliance.texts');
    Route::post('/alliance/settings', [AllianceController::class, 'updateSettings'])->name('alliance.settings');
    Route::post('/alliance/circular', [AllianceController::class, 'sendCircular'])->name('alliance.circular');

    Route::get('/bases', [BasesController::class, 'index'])->name('bases.index');
    Route::get('/premium', [PremiumController::class, 'index'])->name('premium.index');
    Route::post('/premium/hire', [PremiumController::class, 'hire'])->name('premium.hire');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::post('/shop/buy', [ShopController::class, 'buy'])->name('shop.buy');
    Route::post('/shop/supplies', [ShopController::class, 'supplies'])->name('shop.supplies');
    Route::post('/shop/use', [ShopController::class, 'spend'])->name('shop.use');

    // Creation of the commander
    Route::get('/commander', [CommanderController::class, 'index'])->name('commander.index');
    Route::post('/commander', [CommanderController::class, 'introduce'])->name('commander.introduce');
    Route::post('/commander/finish', [CommanderController::class, 'finish'])->name('commander.finish');

    // Character Class
    Route::get('/characterclass', [CharacterClassController::class, 'index'])->name('characterclass.index');
    Route::post('/characterclass/select', [CharacterClassController::class, 'selectClass'])->name('characterclass.select');
    Route::post('/characterclass/deselect', [CharacterClassController::class, 'deselectClass'])->name('characterclass.deselect');

    Route::get('/options', [OptionsController::class, 'index'])->name('options.index');
    Route::post('/options/name', [OptionsController::class, 'name'])->name('options.name');
    Route::post('/options/look', [OptionsController::class, 'look'])->name('options.look');
    Route::post('/options/password', [OptionsController::class, 'password'])->name('options.password');
    Route::post('/options/drones', [OptionsController::class, 'drones'])->name('options.drones');
    Route::post('/options/vacation', [OptionsController::class, 'vacation'])->name('options.vacation');

    Route::get('/highscore', [HighscoreController::class, 'index'])->name('highscore.index');

    Route::impersonate();

    // Chat
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/thread', [ChatController::class, 'thread'])->name('chat.thread');
    Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');

    // Comrades
    Route::get('/buddies', [BuddiesController::class, 'index'])->name('buddies.index');
    Route::get('/buddies/search', [BuddiesController::class, 'search'])->name('buddies.search');
    Route::post('/buddies/send-request', [BuddiesController::class, 'sendRequest'])->name('buddies.sendrequest');
    Route::post('/buddies/requests/{requestId}/cancel', [BuddiesController::class, 'cancelRequest'])->name('buddies.requests.cancel');
    Route::post('/buddies/requests/{requestId}/accept', [BuddiesController::class, 'acceptRequest'])->name('buddies.requests.accept');
    Route::post('/buddies/requests/{requestId}/reject', [BuddiesController::class, 'rejectRequest'])->name('buddies.requests.reject');
    Route::post('/buddies/{playerId}/remove', [BuddiesController::class, 'remove'])->name('buddies.remove');
    Route::post('/buddies/ignore', [BuddiesController::class, 'ignorePlayer'])->name('buddies.ignore');
    Route::post('/buddies/unignore', [BuddiesController::class, 'unignorePlayer'])->name('buddies.unignore');

    Route::get('/rewards', [RewardsController::class, 'index'])->name('rewards.index');
    Route::post('/rewards/change', [RewardsController::class, 'change'])->name('rewards.change');
    Route::post('/rewards/collect', [RewardsController::class, 'collect'])->name('rewards.collect');
    Route::post('/rewards/claim', [RewardsController::class, 'claim'])->name('rewards.claim');
    Route::post('/rewards/guide', [RewardsController::class, 'guide'])->name('rewards.guide');
    Route::post('/rewards/drill', [RewardsController::class, 'drill'])->name('rewards.drill');
    Route::post('/rewards/officer', [RewardsController::class, 'officer'])->name('rewards.officer');
    Route::post('/rewards/seen', [RewardsController::class, 'seen'])->name('rewards.seen');
    Route::post('/rewards/pass', [RewardsController::class, 'pass'])->name('rewards.pass');
    Route::post('/rewards/level', [RewardsController::class, 'level'])->name('rewards.level');
    Route::post('/ajax/planet-move', [PlanetMoveController::class, 'move'])->name('planetMove.move');
    Route::get('/ajax/planet-move/cancel', [PlanetMoveController::class, 'cancel'])->name('planetMove.cancel');

    Route::get('/search', [SearchController::class, 'index'])->name('search.index');
    Route::get('/ajax/search', [SearchController::class, 'search'])->name('search.ajax');

    Route::get('/notes', [NotesController::class, 'index'])->name('notes.index');
    Route::post('/notes', [NotesController::class, 'save'])->name('notes.save');
    Route::post('/notes/delete', [NotesController::class, 'delete'])->name('notes.delete');

    Route::post('ajax/planet-abandon/rename', [PlanetAbandonController::class, 'rename'])->name('planetabandon.rename');
    Route::post('ajax/planet-abandon/abandon', [PlanetAbandonController::class, 'abandon'])->name('planetabandon.abandon');

    Route::get('/server', [ServerSettingsController::class, 'index'])->name('server.index');
});

// Group: all logged in pages:
Route::middleware(['auth', 'globalgame', 'locale', 'admin', 'answers'])->group(function () {
    // Server settings
    Route::get('/admin/server-settings', [AdminServerSettingsController::class, 'index'])->name('admin.serversettings.index');
    Route::post('/admin/server-settings', [AdminServerSettingsController::class, 'update'])->name('admin.serversettings.update');

    // Rules
    Route::get('/admin/rules', [AdminRulesController::class, 'index'])->name('admin.rules.index');
    Route::post('/admin/rules', [AdminRulesController::class, 'update'])->name('admin.rules.update');

    // Fleet Timing Control (test tool)
    Route::get('/admin/fleet-timing', [FleetTimingController::class, 'index'])->name('admin.fleettiming.index');
    Route::post('/admin/fleet-timing/fast-forward', [FleetTimingController::class, 'fastForward'])->name('admin.fleettiming.fast-forward');
    Route::post('/admin/fleet-timing/fast-forward-all', [FleetTimingController::class, 'fastForwardAll'])->name('admin.fleettiming.fast-forward-all');
    Route::post('/admin/fleet-timing/reduce', [FleetTimingController::class, 'reduceTime'])->name('admin.fleettiming.reduce');

    // Server administration (multi-account detection, bans)
    Route::get('/admin/server-administration', [ServerAdministrationController::class, 'index'])->name('admin.server-administration.index');
    Route::post('/admin/server-administration/ban', [ServerAdministrationController::class, 'ban'])->name('admin.server-administration.ban');
    Route::post('/admin/server-administration/unban', [ServerAdministrationController::class, 'unban'])->name('admin.server-administration.unban');
    Route::post('/admin/server-administration/detection-settings', [ServerAdministrationController::class, 'saveDetectionSettings'])->name('admin.server-administration.detection-settings');
    Route::post('/admin/server-administration/dismiss', [ServerAdministrationController::class, 'dismiss'])->name('admin.server-administration.dismiss');
    Route::post('/admin/server-administration/clear-cache', [ServerAdministrationController::class, 'clearCache'])->name('admin.server-administration.clear-cache');
    Route::post('/admin/server-administration/attack-block', [ServerAdministrationController::class, 'saveAttackBlock'])->name('admin.server-administration.attack-block');
    Route::post('/admin/server-administration/stuck-missions/settings', [ServerAdministrationController::class, 'saveStuckMissionSettings'])->name('admin.server-administration.stuck-missions.settings');
    Route::post('/admin/server-administration/stuck-missions/process', [ServerAdministrationController::class, 'processStuckMission'])->name('admin.server-administration.stuck-missions.process');
    Route::post('/admin/server-administration/stuck-missions/recover-homeworld', [ServerAdministrationController::class, 'recoverStuckMissionToHomeworld'])->name('admin.server-administration.stuck-missions.recover-homeworld');

    // Developer shortcuts
    Route::get('/admin/developer-shortcuts', [DeveloperShortcutsController::class, 'index'])->name('admin.developershortcuts.index');
    Route::post('/admin/developer-shortcuts', [DeveloperShortcutsController::class, 'update'])->name('admin.developershortcuts.update');
    Route::post('/admin/developer-shortcuts/resources', [DeveloperShortcutsController::class, 'updateResources'])->name('admin.developershortcuts.update-resources');
    Route::post('/admin/developer-shortcuts/impersonate', [DeveloperShortcutsController::class, 'impersonate'])->name('admin.developershortcuts.impersonate');
    Route::post('/admin/developershortcuts/create-at-coords', [DeveloperShortcutsController::class, 'createAtCoords'])->name('admin.developershortcuts.create-at-coords');
    Route::post('/admin/developershortcuts/create-debris', [DeveloperShortcutsController::class, 'createDebris'])->name('admin.developershortcuts.create-debris');
    Route::post('/admin/developershortcuts/update-dark-matter', [DeveloperShortcutsController::class, 'updateDarkMatter'])->name('admin.developershortcuts.update-dark-matter');
});
