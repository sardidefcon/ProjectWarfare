<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\GameObjects\Models\UnitObject;
use OGame\Models\Resources;
use OGame\Services\AuctionService;
use OGame\Services\DarkMatterService;
use OGame\Services\ImportService;
use OGame\Services\MerchantService;
use OGame\Services\MerchantStateService;
use OGame\Services\ObjectService;
use OGame\Services\PlayerService;

class MerchantController extends OGameController
{
    /**
     * Shows the merchants that exchange resources, which the interface draws from the state.
     *
     * @throws Exception
     */
    public function index(MerchantStateService $state): View
    {
        return $this->show($state, 'exchange');
    }

    /**
     * Shows the merchant that buys ships and defenses.
     *
     * @throws Exception
     */
    public function scrap(MerchantStateService $state): View
    {
        return $this->show($state, 'scrap');
    }

    /**
     * Shows the auction house.
     *
     * @throws Exception
     */
    public function auction(MerchantStateService $state): View
    {
        return $this->show($state, 'auction');
    }

    /**
     * Shows the container of the day.
     *
     * @throws Exception
     */
    public function imports(MerchantStateService $state): View
    {
        return $this->show($state, 'imports');
    }

    /**
     * Bids resources of the current base for the item of the auction.
     */
    public function bid(Request $request, PlayerService $player, AuctionService $auctions): JsonResponse
    {
        $request->validate(['auction' => 'required|integer']);
        $payment = $this->payment($request);

        try {
            $auctions->bid($player, $request->integer('auction'), $payment);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Pays for the container of the day and opens it.
     */
    public function openContainer(Request $request, PlayerService $player, ImportService $imports): JsonResponse
    {
        $payment = $this->payment($request);

        try {
            $import = $imports->open($player, $payment);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }

        return response()->json(['status' => 'success', 'item' => $import->item, 'quality' => $import->quality]);
    }

    /**
     * Resources that the player pays with.
     */
    private function payment(Request $request): Resources
    {
        $request->validate(array_fill_keys(['metal', 'crystal', 'deuterium'], 'integer|min:0|max:1000000000000'));

        return new Resources($request->integer('metal'), $request->integer('crystal'), $request->integer('deuterium'));
    }

    /**
     * @throws Exception
     */
    private function show(MerchantStateService $state, string $screen): View
    {
        $this->setBodyId('traderOverview');

        return view('ingame.base')->with(['page' => 'merchant', 'screen' => $screen, 'state' => $state->page()]);
    }

    /**
     * Call a merchant (planet-agnostic, user-level)
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function callMerchant(Request $request, PlayerService $player): JsonResponse
    {
        $merchantType = $request->input('type');

        try {
            $result = MerchantService::callMerchant($player, $merchantType);

            if ($result['success']) {
                // Store active merchant in cache (user-level, not planet-specific, persists until used/replaced)
                cache()->forever('active_merchant_' . $player->getId(), [
                    'type' => $merchantType,
                    'trade_rates' => $result['tradeRates'] ?? [],
                    'called_at' => time(),
                ]);
            }

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Execute a trade with the merchant
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function executeTrade(Request $request, PlayerService $player): JsonResponse
    {
        $giveResource = $request->input('give_resource');
        $receiveResources = $request->input('receive_resources', []);
        // Remove commas and spaces from input before converting to int
        $giveAmount = (int)str_replace([',', ' '], '', $request->input('give_amount'));

        // Sanitize receive_resources: ensure all amounts are positive integers
        if (!is_array($receiveResources)) {
            $receiveResources = [];
        }
        $sanitizedReceiveResources = [];
        foreach ($receiveResources as $resource => $amount) {
            $sanitizedAmount = (int)str_replace([',', ' '], '', (string)$amount);
            if ($sanitizedAmount > 0) {
                $sanitizedReceiveResources[(string)$resource] = $sanitizedAmount;
            }
        }

        // Backward compatibility: convert legacy single receive_resource + give_amount format
        // Old format: receive_resource='crystal', give_amount=3000  → get floor(3000 * rate) crystal
        if (empty($sanitizedReceiveResources) && $request->has('receive_resource')) {
            $singleResource = (string)$request->input('receive_resource');
            $validLegacyResources = ['metal', 'crystal', 'deuterium'];
            if (in_array($singleResource, $validLegacyResources)) {
                $activeMerchant = cache()->get('active_merchant_' . $player->getId());
                if ($activeMerchant && isset($activeMerchant['trade_rates']['receive'][$singleResource])) {
                    $receiveRate = (float)$activeMerchant['trade_rates']['receive'][$singleResource]['rate'];
                    $giveRate = MerchantService::getBaseRate((string)$giveResource);
                    $receiveAmount = (int)floor($giveAmount * ($receiveRate / $giveRate));
                    if ($receiveAmount > 0) {
                        $sanitizedReceiveResources[$singleResource] = $receiveAmount;
                    }
                }
            }
        }

        try {
            // Get current planet (resources will be deducted from current planet)
            $planet = $player->planets->current();

            // Execute the trade
            $result = MerchantService::executeTrade(
                $player,
                $planet,
                $giveResource,
                $sanitizedReceiveResources,
                $giveAmount
            );

            if ($result['success']) {
                // Remove the active merchant from cache (one-time trade only)
                cache()->forget('active_merchant_' . $player->getId());
            }

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Dismiss the current merchant without trading
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function dismissMerchant(Request $request, PlayerService $player): JsonResponse
    {
        // Remove merchant from cache
        cache()->forget('active_merchant_' . $player->getId());

        return response()->json([
            'success' => true,
            'message' => __('t_merchant.success.merchant_dismissed'),
        ]);
    }

    /**
     * Bargain with scrap merchant to increase offer percentage
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function scrapBargain(Request $request, PlayerService $player): JsonResponse
    {
        $planet = $player->planets->current();
        $user = $player->getUser();

        $scrapSession = MerchantService::getScrapOffer($planet->getPlanetId());

        // Check if already at max
        if ($scrapSession['offer_percentage'] >= MerchantService::SCRAP_MAX_PERCENTAGE) {
            return response()->json([
                'success' => false,
                'message' => __('t_merchant.error.scrap.offer_at_maximum'),
            ], 400);
        }

        // Calculate cost
        $bargainCost = MerchantService::getBargainCost($scrapSession['bargain_count']);

        // Check dark matter
        if ($user->dark_matter < $bargainCost) {
            return response()->json([
                'success' => false,
                'message' => __('t_merchant.error.scrap.insufficient_dark_matter'),
            ], 400);
        }

        // Deduct dark matter
        try {
            $darkMatterService = resolve(DarkMatterService::class);
            $darkMatterService->debit($user, $bargainCost, 'scrap_bargain', 'Scrap merchant bargain');
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('t_merchant.error.scrap.insufficient_dark_matter'),
            ], 400);
        }

        // Increase offer by 5-14% (appears to be 9% increments based on wiki)
        $increase = rand(5, 14);
        $newPercentage = min(MerchantService::SCRAP_MAX_PERCENTAGE, $scrapSession['offer_percentage'] + $increase);

        // Update cache (persists until trade is executed)
        $scrapSession['offer_percentage'] = $newPercentage;
        $scrapSession['bargain_count']++;
        cache()->forever('scrap_merchant_' . $planet->getPlanetId(), $scrapSession);

        // Calculate new cost for next bargain
        $newCost = MerchantService::getBargainCost($scrapSession['bargain_count']);

        // Refresh user to get updated dark matter balance after deduction
        $user->refresh();

        return response()->json([
            'success' => true,
            'newPercentage' => $newPercentage,
            'bargainCount' => $scrapSession['bargain_count'],
            'darkMatter' => $user->dark_matter,
            'newCost' => $newCost,
        ]);
    }

    /**
     * Execute scrap trade
     *
     * @param Request $request
     * @param PlayerService $player
     * @return JsonResponse
     */
    public function scrapExecute(Request $request, PlayerService $player): JsonResponse
    {
        $items = $request->input('items', []);
        $confirmed = $request->input('confirmed', false);

        if (empty($items)) {
            return response()->json([
                'success' => false,
                'message' => __('t_merchant.error.scrap.no_items_selected'),
            ], 400);
        }

        $planet = $player->planets->current();
        $objectService = resolve(ObjectService::class);

        $scrapSession = MerchantService::getScrapOffer($planet->getPlanetId());

        $offerPercentage = $scrapSession['offer_percentage'];

        // Get current storage capacity
        $storageCapacity = [
            'metal' => $planet->metalStorage()->get(),
            'crystal' => $planet->crystalStorage()->get(),
            'deuterium' => $planet->deuteriumStorage()->get(),
        ];

        $currentResources = $planet->getResources();
        $freeMetalStorage = max(0, $storageCapacity['metal'] - $currentResources->metal->get());
        $freeCrystalStorage = max(0, $storageCapacity['crystal'] - $currentResources->crystal->get());
        $freeDeuteriumStorage = max(0, $storageCapacity['deuterium'] - $currentResources->deuterium->get());

        // First pass: validate amounts and check storage capacity
        $adjustedItems = [];
        $warnings = [];
        $hasReductions = false;

        foreach ($items as $itemId => $amount) {
            // Remove commas and spaces from input before converting to int
            $amount = (int)str_replace([',', ' '], '', $amount);
            if ($amount <= 0) {
                continue;
            }

            // Only ships and defenses can be scrapped
            $object = $objectService->getObjectById((int)$itemId);
            if (!$object instanceof UnitObject) {
                return response()->json([
                    'success' => false,
                    'message' => __('t_merchant.error.scrap.no_items_selected'),
                ], 400);
            }

            // Check if player has enough
            $currentAmount = $planet->getObjectAmount($object->machine_name);
            if ($currentAmount < $amount) {
                return response()->json([
                    'success' => false,
                    'message' => __('t_merchant.error.scrap.not_enough_item', ['item' => $object->title]),
                ], 400);
            }

            // Calculate resources per unit
            $metalPerUnit = (int)floor($object->price->resources->metal->get() * ($offerPercentage / 100));
            $crystalPerUnit = (int)floor($object->price->resources->crystal->get() * ($offerPercentage / 100));
            $deuteriumPerUnit = (int)floor($object->price->resources->deuterium->get() * ($offerPercentage / 100));

            // Calculate maximum amount that can be scrapped based on storage
            $maxByMetal = $metalPerUnit > 0 ? (int)floor($freeMetalStorage / $metalPerUnit) : PHP_INT_MAX;
            $maxByCrystal = $crystalPerUnit > 0 ? (int)floor($freeCrystalStorage / $crystalPerUnit) : PHP_INT_MAX;
            $maxByDeuterium = $deuteriumPerUnit > 0 ? (int)floor($freeDeuteriumStorage / $deuteriumPerUnit) : PHP_INT_MAX;

            $maxAmount = min($amount, $maxByMetal, $maxByCrystal, $maxByDeuterium, $currentAmount);

            if ($maxAmount < $amount) {
                // Storage is insufficient, need to reduce amount
                $hasReductions = true;
                $warnings[] = [
                    'itemId' => $itemId,
                    'itemName' => $object->title,
                    'requestedAmount' => $amount,
                    'adjustedAmount' => $maxAmount,
                    'message' => __('t_merchant.error.scrap.storage_insufficient', [
                        'item' => $object->title,
                        'amount' => $maxAmount
                    ])
                ];
            }

            // Always add items to adjustedItems (even if 0) so frontend knows to update the field
            $adjustedItems[$itemId] = $maxAmount;

            // Update available storage for next iteration (only if maxAmount > 0)
            if ($maxAmount > 0) {
                $freeMetalStorage -= $metalPerUnit * $maxAmount;
                $freeCrystalStorage -= $crystalPerUnit * $maxAmount;
                $freeDeuteriumStorage -= $deuteriumPerUnit * $maxAmount;
            }
        }

        // If there were reductions, return error with adjusted amounts so user can review
        if ($hasReductions) {
            return response()->json([
                'success' => false,
                'needsConfirmation' => true,
                'message' => $warnings[0]['message'],
                'warnings' => $warnings,
                'adjustedItems' => $adjustedItems,
            ], 400);
        }

        if (empty($adjustedItems)) {
            return response()->json([
                'success' => false,
                'message' => __('t_merchant.error.scrap.no_storage_space'),
            ], 400);
        }

        // If not confirmed, return success to indicate validation passed
        // The frontend will then show the confirmation dialog
        if (!$confirmed) {
            return response()->json([
                'success' => true,
                'validated' => true,
            ]);
        }

        // Calculate total resources to return
        $totalMetal = 0;
        $totalCrystal = 0;
        $totalDeuterium = 0;

        foreach ($adjustedItems as $itemId => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $object = $objectService->getObjectById((int)$itemId);
            if (!$object) {
                continue;
            }

            // Calculate return resources
            $cost = $object->price;
            $totalMetal += $cost->resources->metal->get() * $amount;
            $totalCrystal += $cost->resources->crystal->get() * $amount;
            $totalDeuterium += $cost->resources->deuterium->get() * $amount;
        }

        // Apply offer percentage
        $returnMetal = (int)floor($totalMetal * ($offerPercentage / 100));
        $returnCrystal = (int)floor($totalCrystal * ($offerPercentage / 100));
        $returnDeuterium = (int)floor($totalDeuterium * ($offerPercentage / 100));

        // Execute the trade: remove adjusted items and add resources
        foreach ($adjustedItems as $itemId => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $object = $objectService->getObjectById((int)$itemId);
            if ($object) {
                $planet->removeUnit($object->machine_name, $amount);
            }
        }

        // Add resources
        $resources = new Resources($returnMetal, $returnCrystal, $returnDeuterium, 0);
        $planet->addResources($resources);

        // Clear scrap merchant from cache (trade executed)
        cache()->forget('scrap_merchant_' . $planet->getPlanetId());

        // Pick a random merchant response message
        $merchantMessages = [
            __('t_merchant.scrap_message_1'),
            __('t_merchant.scrap_message_2'),
            __('t_merchant.scrap_message_3'),
        ];
        $randomMessage = $merchantMessages[array_rand($merchantMessages)];

        return response()->json([
            'success' => true,
            'message' => $randomMessage,
            'returned' => [
                'metal' => $returnMetal,
                'crystal' => $returnCrystal,
                'deuterium' => $returnDeuterium,
            ],
        ]);
    }
}
