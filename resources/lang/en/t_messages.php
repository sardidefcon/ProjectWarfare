<?php

return [
    // ------------------------
    'welcome_message' => [
        'from' => config('app.name'),
        'subject' => 'Welcome to '.config('app.name').'!',
        'body' => 'Greetings Commander :player!

Congratulations on starting your illustrious career. I will be here to guide you through your first steps.

On the left you can see the menu which allows you to supervise and govern your nation.

You’ve already seen the Overview. Resources and Facilities allow you to construct buildings to help you expand your nation. Start by building a Solar Park to supply your production buildings with Electricity.

Then expand your Mine and Electronics Plant to produce vital resources. Otherwise, simply take a look around for yourself. You’ll soon feel well at home, I’m sure.

You can find more help, tips and tactics here:

Discord Chat: Discord Server
Forum: '.config('app.name').' Forum
Support: Game Support

You’ll only find current announcements and changes to the game in the forums.


Now you’re ready for the future. Good luck!

This message will be deleted in 7 days.',
    ],

    // ------------------------
    'return_of_fleet_with_resources' => [
        'from' => 'Fleet Command',
        'subject' => 'Return of a fleet',
        'body' => 'Your fleet is returning from :from to :to and delivered its goods:

Materials: :metal
Components: :crystal
Fuel: :deuterium',
    ],

    // ------------------------
    'return_of_fleet' => [
        'from' => 'Fleet Command',
        'subject' => 'Return of a fleet',
        'body' => 'Your fleet is returning from :from to :to.

The fleet doesn\'t deliver goods.',
        ],

    // ------------------------
    'fleet_deployment_with_resources' => [
        'from' => 'Fleet Command',
        'subject' => 'Return of a fleet',
        'body' => 'One of your fleets from :from has reached :to and delivered its goods:

Materials: :metal
Components: :crystal
Fuel: :deuterium',
    ],

    // ------------------------
    'fleet_deployment' => [
        'from' => 'Fleet Command',
        'subject' => 'Return of a fleet',
        'body' => 'One of your fleets from :from has reached :to. The fleet doesn`t deliver goods.',
        ],

    // ------------------------
    'transport_arrived' => [
        'from' => 'Fleet Command',
        'subject' => 'Reaching a base',
        'body' => 'Your fleet from :from reaches :to and delivers its goods:
Materials: :metal Components: :crystal Fuel: :deuterium',
        ],

    // ------------------------
    'transport_received' => [
        'from' => 'Fleet Command',
        'subject' => 'Incoming fleet',
        'body' => 'An incoming fleet from :from has reached your base :to and delivered its goods:
Materials: :metal Components: :crystal Fuel: :deuterium',
    ],

    // ------------------------
    'acs_defend_arrival_host' => [
        'from' => 'Maritime Surveillance',
        'subject' => 'Fleet is stopping',
        'body' => 'A fleet has arrived at :to.',
    ],

    // ------------------------
    'acs_defend_arrival_sender' => [
        'from' => 'Fleet Command',
        'subject' => 'Fleet is stopping',
        'body' => 'A fleet has arrived at :to.',
    ],

    // ------------------------
    'colony_established' => [
        'from' => 'Fleet Command',
        'subject' => 'New Base Report',
        'body' => 'The fleet has arrived at the assigned coordinates :coordinates, established a new base there and is beginning to develop it immediately.',
    ],

    // ------------------------
    'colony_establish_fail_astrophysics' => [
        'from' => 'Landing Force',
        'subject' => 'New Base Report',
        'body' => 'The fleet has arrived at assigned coordinates :coordinates and ascertains that the location is suitable for a new base. Shortly after starting work, the crews realise that their knowledge of Expeditionary Operations is not sufficient to establish it.',
    ],

    // ------------------------
    'espionage_report' => [
        'from' => 'Fleet Command',
        'subject' => 'Reconnaissance report from :planet',
    ],

    // ------------------------
    'espionage_detected' => [
        'from' => 'Fleet Command',
        'subject' => 'Reconnaissance report from Base :planet',
        'body' => "A foreign fleet from base :planet (:attacker_name) was sighted near your base\n:defender\nChance of counter-espionage: :chance%",
    ],

    // ------------------------
    'battle_report' => [
        'from' => 'Fleet Command',
        'subject' => 'Combat report :planet',
    ],

      // ------------------------
    'fleet_lost_contact' => [
        'from' => 'Fleet Command',
        'subject' => 'Contact with the attacking fleet has been lost. :coordinates',
        'body' => '(That means it was destroyed in the first round.)',
    ],

    // ------------------------
    'platform_destroyed' => [
        'from' => 'Fleet Command',
        'subject' => 'Platform destroyed',
        'body' => 'Your fleet reached :coordinates and found the platform in flames, sinking. There was nothing left to fight. The fleet returns without incident.',
        'wreckage' => 'There is still wreckage in the water, in case you want to send Salvage Ships.',
    ],
    'platform_abandoned' => [
        'from' => 'Fleet Command',
        'subject' => 'Platform abandoned',
        'body' => 'Your fleet reached :coordinates, but the Black Tide was already gone. The fleet returns without incident.',
    ],

    // ------------------------
    'debris_field_harvest' => [
        'from' => 'Fleet',
        'subject' => 'Salvage report from the wreckage at :coordinates',
        'body' => 'Your :ship_name (:ship_amount ships) have a total storage capacity of :storage_capacity. At the target :to, :metal Materials, :crystal Components and :deuterium Fuel are drifting in the water. You have salvaged :harvested_metal Materials, :harvested_crystal Components and :harvested_deuterium Fuel.',
    ],

    // ------------------------
    // Expedition generic message parts
    'expedition_resources_captured' => ':resource_type :resource_amount have been captured.',
    'expedition_dark_matter_captured' => '(:dark_matter_amount Influence)',
    'expedition_units_captured' => 'The following ships are now part of the fleet:',

    'expedition_unexplored_statement' => 'Entry from the communication officers logbook: It seems that these waters have not been explored yet.',

    // Expedition Failed
    'expedition_failed' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionFailed class.
        'body' => [
            '1' => 'A failure in the central computers of the flagship forced us to abort the expedition. The fleet is returning home empty-handed.',
            '2' => 'The expedition was caught in a powerful current and needed some time to break free. A lot of Fuel was consumed, and the fleet had to return without any results.',
            '3' => 'A faulty chart led the expedition far off course and almost onto a reef. The fleet found its bearings again, but the way back will take longer than expected.',
            '4' => 'A failure in the reactor of the flagship nearly destroyed the entire expedition fleet. The engineers prevented the worst, but the repairs took so long that the expedition had to return without achieving its goal.',
            '5' => 'An outbreak of fever spread through the crews within days. By the time everyone was back on their feet, there was too little Fuel left to continue, and the mission was aborted.',
            '6' => 'The new navigation system still has its faults. It sent the expedition in the wrong direction and used up most of the Fuel. Somewhat disappointed, the fleet is returning at low speed.',
            '7' => 'Your expedition has learned how empty the ocean can be. There was not a single island, ship or signal that could have made this voyage interesting.',
            '8' => 'Magnetic disturbances confused the instruments and the lookouts reported ships that were not there. The expedition did not bring anything back.',
            '9' => 'Your expedition took gorgeous pictures of the northern lights. Nothing useful came of it, but there is a good chance of winning the photo competition in next month\'s fleet magazine.',
            '10' => 'Your expedition followed odd signals for some time and finally found an old research buoy that had been drifting for decades. It was recovered, and several museums at home have already voiced their interest.',
            '11' => 'Despite the first, very promising radar images of this area, we unfortunately returned empty-handed.',
            '12' => 'Besides a few quaint seabirds that settled on deck, this expedition brings nothing exciting back from the trip.',
            '13' => 'The flagship collided with an unlit freighter in thick fog. The freighter sank and the damage to the flagship was substantial. The fleet will begin its way back once the most urgent repairs have been carried out.',
            '14' => 'Our expedition came across a settlement on a remote island that had been abandoned long ago. After landing, the crew began to suffer from a dangerous infection. We had to abort the mission to treat the sick and are coming home empty-handed.',
            '15' => 'A computer virus attacked the navigation system shortly after we left port and caused the expedition fleet to sail in circles. Needless to say, the expedition was not very successful.',
        ],
    ],

    // Gain Resources
    'expedition_gain_resources' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionGainResources class.
        // Ids are append-only: message_variation_id is persisted on sent messages, so existing ids must keep
        // their text and new messages must be added at the end. The find-variant tier (normal/rare/exceptional)
        // of each id is defined in the ExpeditionGainResources class.
        'body' => [
            '1' => 'On an isolated island we found some easily accessible deposits and mined them successfully.', // normal
            '2' => 'Your expedition discovered a small atoll from which some resources could be recovered.', // normal
            '3' => 'Your expedition found an old, fully loaded but deserted freighter convoy. Some of the resources could be recovered.', // rare
            '4' => 'Your expedition reports the discovery of a giant shipwreck. Its equipment was beyond repair, but it was dismantled and yielded some useful resources.', // normal
            '5' => 'On a tiny island your expedition found a huge forgotten supply store. The crew ashore is working to load everything on board.', // rare
            '6' => 'The waters around an unknown archipelago contained countless resources. The expedition ships are coming back and their holds are full!', // exceptional
            '7' => 'Your expedition came across some shipwrecks from an old battle. Some of the parts could be recovered and recycled.', // normal
            '8' => 'We met a small convoy of civilian ships in desperate need of food and medicine. In exchange, we received plenty of useful resources.', // rare
            '9' => 'The expedition found an abandoned and heavily contaminated industrial port. With the help of automated drones, we recovered as many resources as possible.', // rare
        ],
    ],

    // Gain Dark Matter
    'expedition_gain_dark_matter' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionGainDarkMatter class.
        // Ids are append-only: message_variation_id is persisted on sent messages, so existing ids must keep
        // their text and new messages must be added at the end. The find-variant tier (normal/rare/exceptional)
        // of each id is defined in the ExpeditionGainDarkMatter class.
        'body' => [
            '1' => 'The expedition followed some odd signals and rescued the crew of a damaged research vessel. Their government thanks you with a little Influence.', // normal
            '2' => 'The expedition made useful contacts and gained some Influence.', // normal
            '3' => 'We met the eccentric owner of a small yacht, who offered us some Influence in exchange for help with a few simple calculations.', // normal
            '4' => 'We searched an abandoned ship and found a case of sealed documents in the cargo hold. They are worth some Influence!', // normal
            '5' => 'Our expedition mediated in a dispute between two island states. Both sides were so grateful that they promised us their support, which brings us some Influence.', // normal
            '6' => 'Our expedition boarded a ghost ship. We found no hint of what happened to its crew, but its diplomatic mail is worth a small amount of Influence.', // normal
            '7' => 'Our expedition carried out a unique rescue operation in a heavy storm. The whole world was watching, and we gained Influence.', // rare
            '8' => 'Our expedition located a rusty, abandoned drilling platform. The platform itself was useless, but the records left behind in the control room are worth some Influence.', // normal
            '9' => 'Our expedition reports a spectacular success: it brought together several rival fleets for a joint exercise. We are using the moment to gain as much Influence as we can.', // rare
            '10' => 'A surprising peace agreement was signed on board your flagship. This gains you a large amount of Influence!', // exceptional
        ],
    ],

    // Gain Ships
    'expedition_gain_ships' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionGainShips class.
        // Ids are append-only: message_variation_id is persisted on sent messages, so existing ids must keep
        // their text and new messages must be added at the end. The find-variant tier (normal/rare/exceptional)
        // of each id is defined in the ExpeditionGainShips class.
        'body' => [
            '1' => 'Our expedition found a base that was almost destroyed in a series of wars. Several ships are still drifting in the harbor, and the technicians are trying to repair some of them. Maybe we will also find out what happened here.', // normal
            '2' => 'We found a deserted pirate hideout. There are some old ships at the pier. Our technicians are figuring out whether some of them are still useful.', // normal
            '3' => 'Your expedition came across the shipyard of a base that was abandoned long ago. In its docks they discovered some ships that could be salvaged. The technicians are trying to get some of them to sail again.', // normal
            '4' => 'We came across the remains of a previous expedition! Our technicians will try to get some of the ships to work again.', // normal
            '5' => 'Our expedition came across an old automated shipyard. Some of the ships are still under construction, and our technicians are trying to restart the generators of the yard.', // normal
            '6' => 'We found the remains of an armada. The technicians went straight to the ships that were almost intact and are trying to get them to work again.', // rare
            '7' => 'We found the abandoned naval base of a state that no longer exists. Some of your technicians and crews went ashore to look for ships which could still be used.', // rare
            '8' => 'We found an enormous ship graveyard. Some of the technicians from the expedition fleet were able to get some of the ships to work again.', // exceptional
        ],
    ],

    // Gain Item
    'expedition_gain_item' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionGainItem class.
        'body' => [
            '1' => 'A fleeing fleet left an item behind, in order to distract us in aid of their escape.',
        ],
    ],

    // Failed and Speedup
    'expedition_failed_and_speedup' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionSpeedup class.
        'body' => [
            '1' => 'Your expedition does not report anything unusual in the explored area. But the fleet had a strong tailwind and favorable currents, and is returning home a bit earlier.',
            '2' => 'The new and daring commander took an uncharted strait to shorten the way back! However, the expedition itself did not bring anything new.',
            '3' => 'An unexpected boost in engine performance hastened the return of the expedition. First reports say that they do not have anything thrilling to tell.',
        ],
    ],

    // Failure and Delay
    'expedition_failed_and_delay' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionDelay class.
        'body' => [
            '1' => 'Your expedition sailed into an area full of thunderstorms. Lightning overloaded the power supply, and most of the ships\' main systems failed. Your mechanics avoided the worst, but the expedition is going to return with a big delay.',
            '2' => 'Your navigator made a serious error in the calculations and plotted the wrong course. Not only did the fleet miss the target completely, but the return trip will take a lot more time than originally planned.',
            '3' => 'A severe storm scattered the expedition, and it will take quite some time to gather the ships again. There was nothing but open water in that area. The fleet will return later than expected.',
        ],
    ],

    // Battle
    'expedition_battle' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionBattle class.
        'body' => [
            '1' => 'Some raiders are attacking us with boats that can hardly be called warships. If the fire gets serious we will be forced to fire back.',
            '2' => 'We needed to fight some pirates which were, fortunately, only a few.',
            '3' => 'We caught some radio transmissions from some drunk pirates. Seems like we will be under attack soon.',
            '4' => 'Our expedition was attacked by a small group of unknown ships!',
            '5' => 'Some really desperate pirates tried to capture our expedition fleet.',
            '6' => 'Some unmarked warships attacked the expedition fleet without warning!',
            '7' => 'Your expedition fleet had an unfriendly encounter with an unknown force.',
        ],
    ],

    // Battle - Pirates
    'expedition_battle_pirates' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        'body' => [
            '1' => 'Some raiders are attacking us with boats that can hardly be called warships. If the fire gets serious we will be forced to fire back.',
            '2' => 'We needed to fight some pirates which were, fortunately, only a few.',
            '3' => 'We caught some radio transmissions from some drunk pirates. Seems like we will be under attack soon.',
            '4' => 'Our expedition was attacked by a small group of pirates!',
            '5' => 'Some really desperate pirates tried to capture our expedition fleet.',
            '6' => 'Pirates ambushed the expedition fleet without warning!',
            '7' => 'A ragtag fleet of pirates intercepted us, demanding tribute.',
        ],
    ],

    // Battle - Aliens
    'expedition_battle_aliens' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        'body' => [
            '1' => 'We picked up strange signals from unknown ships. They turned out to be hostile!',
            '2' => 'A patrol of a rogue fleet detected our expedition and attacked immediately!',
            '3' => 'Your expedition fleet had an unfriendly encounter with an unknown force.',
            '4' => 'Some unmarked warships attacked the expedition fleet without warning!',
            '5' => 'A fleet of rogue warships emerged from a fog bank and engaged us!',
            '6' => 'We encountered a rogue fleet with very modern equipment and no peaceful intentions.',
            '7' => 'Our sensors detected unknown radar signals before the rogue fleet attacked!',
        ],
    ],

    // Loss of Fleet
    'expedition_loss_of_fleet' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionLossOfFleet class.
        'body' => [
            '1' => 'A huge storm struck the expedition fleet in the middle of the night. Radio contact was lost, and all ships must be considered lost at sea.',
        ],
    ],

    // Merchant Found
    'expedition_merchant_found' => [
        'from' => 'Fleet Command',
        'subject' => 'Expedition Result',
        // An expedition message can have different variations which are parsed by the ExpeditionMerchantFound class.
        'body' => [
            '1' => 'Your expedition fleet made contact with a friendly trading nation. They announced that they would send a representative with goods to trade to your bases.',
            '2' => 'A mysterious merchant vessel approached your expedition. The trader offered to visit your bases and provide special trading services.',
            '3' => 'The expedition encountered an international merchant convoy. One of the merchants has agreed to visit your main base to offer trading opportunities.',
        ],
    ],

    // ------------------------
    // Buddy Request Received
    'buddy_request_received' => [
        'from' => 'Buddies',
        'subject' => 'Comrade request',
        'body' => 'You have received a request from :sender_name to be comrades.',
    ],

    // ------------------------
    // Buddy Request Accepted
    'buddy_request_accepted' => [
        'from' => 'Buddies',
        'subject' => 'Comrade request accepted',
        'body' => 'Player :accepter_name is your comrade now.',
    ],

    // ------------------------
    // Buddy Removed
    'auction_won' => [
        'from' => 'Auction house',
        'subject' => 'You won the auction',
        'body' => 'Your bid was the highest. The item is in your inventory: :item.',
    ],
    'auction_lost' => [
        'from' => 'Auction house',
        'subject' => 'Another commander won the auction',
        'body' => 'Someone bid more than you for this item: :item. Your resources are back at the bases that paid them.',
    ],
    'buddy_removed' => [
        'from' => 'Buddies',
        'subject' => 'A comrade left you',
        'body' => 'Player :remover_name is no longer your comrade.',
    ],

    // ------------------------
    // Missile Attack Report (Attacker)
    'missile_attack_report' => [
        'from' => 'Fleet Command',
        'subject' => 'Missile strike on :target_coords',
        'body' => 'Your ballistic missiles from :origin_planet_name :origin_planet_coords (ID: :origin_planet_id) have reached their target at :target_planet_name :target_coords (ID: :target_planet_id, Type: :target_type).

Missiles launched: :missiles_sent
Missiles intercepted: :missiles_intercepted
Missiles hit: :missiles_hit

Defenses destroyed: :defenses_destroyed',
    ],

    // ------------------------
    // Missile Defense Report (Defender)
    'missile_defense_report' => [
        'from' => 'Defense Command',
        'subject' => 'Missile strike on :planet_coords',
        'body' => 'Your base :planet_name at :planet_coords (ID: :planet_id) has been attacked by ballistic missiles from :attacker_name!

Incoming missiles: :missiles_incoming
Missiles intercepted: :missiles_intercepted
Missiles hit: :missiles_hit

Defenses destroyed: :defenses_destroyed',
    ],

    // ------------------------
    // Alliance Broadcast
    'alliance_broadcast' => [
        'from' => ':sender_name',
        'subject' => '[:alliance_tag] Alliance broadcast from :sender_name',
        'body' => ':message',
    ],

    // ------------------------
    // Alliance Application Received
    'alliance_application_received' => [
        'from' => 'Alliance Management',
        'subject' => 'New alliance application',
        'body' => 'Player :applicant_name has applied to join your alliance.

Application message:
:application_message',
    ],

    // Planet relocation messages
    'planet_relocation_success' => [
        'from' => 'Manage bases',
        'subject' => ':planet_name`s relocation has been successful',
        'body' => 'The base :planet_name has been successfully relocated from the coordinates [coordinates]:old_coordinates[/coordinates] to [coordinates]:new_coordinates[/coordinates].',
    ],

    // Fleet union invite
    'fleet_union_invite' => [
        'from' => 'Fleet Command',
        'subject' => 'Invitation to alliance combat',
        'body' => ':sender_name invited you to mission :union_name against :target_player on [:target_coords], the fleet has been timed for :arrival_time.

CAUTION: Time of arrival can change due to joining fleets. Each new fleet may extend this time by a maximum of 30 %, otherwise it won`t be allowed to join.

NOTE: The total strength of all participants compared to the total strength of defenders determines whether it will be an honourable battle or not.',
    ],

    // Building upgrade messages
    'Shipyard is being upgraded.' => 'Arsenal is being upgraded.',
    'Nanite Factory is being upgraded.' => 'Industrial Complex is being upgraded.',

    // ------------------------
    // Moon destruction messages (attacker)
    // TODO: these moon destruction messages are not correct and should be updated with
    // real official messages from the original game. These are just placeholders for now.
    'moon_destruction_success' => [
        'from' => 'Fleet Command',
        'subject' => 'Outpost :moon_name [:moon_coords] has been destroyed!',
        'body' => 'With a destruction probability of :destruction_chance and a Supercarrier loss probability of :loss_chance, your fleet has successfully destroyed the outpost :moon_name at :moon_coords.',
    ],

    // ------------------------
    'moon_destruction_failure' => [
        'from' => 'Fleet Command',
        'subject' => 'Outpost strike at :moon_coords failed',
        'body' => 'With a destruction probability of :destruction_chance and a Supercarrier loss probability of :loss_chance, your fleet failed to destroy the outpost :moon_name at :moon_coords. The fleet is returning.',
    ],

    // ------------------------
    'moon_destruction_catastrophic' => [
        'from' => 'Fleet Command',
        'subject' => 'Catastrophic loss during outpost strike at :moon_coords',
        'body' => 'With a destruction probability of :destruction_chance and a Supercarrier loss probability of :loss_chance, your fleet failed to destroy the outpost :moon_name at :moon_coords. In addition, all Supercarriers were lost in the attempt. There is no wreckage.',
    ],

    // ------------------------
    'moon_destruction_mission_failed' => [
        'from' => 'Fleet Command',
        'subject' => 'Outpost strike mission failed at :coordinates',
        'body' => 'Your fleet arrived at :coordinates but no outpost was found at the target location. The fleet is returning.',
    ],

    // ------------------------
    // Moon destruction messages (defender)
    'moon_destruction_repelled' => [
        'from' => 'Maritime Surveillance',
        'subject' => 'Destruction attempt on outpost :moon_name [:moon_coords] repelled',
        'body' => ':attacker_name attacked your outpost :moon_name at :moon_coords with a destruction probability of :destruction_chance and a Supercarrier loss probability of :loss_chance. Your outpost has survived the attack!',
    ],

    // ------------------------
    'moon_destroyed' => [
        'from' => 'Maritime Surveillance',
        'subject' => 'Outpost :moon_name [:moon_coords] has been destroyed!',
        'body' => 'Your outpost :moon_name at :moon_coords has been destroyed by a Supercarrier fleet belonging to :attacker_name!',
    ],

    // ------------------------
    // Missile strikes
    'missiles' => [
        'sent' => ':count missiles from your base :from hit the base :to!',
        'sent_one' => '1 missile from your base :from hit the base :to!',
        'received' => 'Your base :base has been attacked by ballistic missiles from :player!',
        'incoming' => 'Incoming missiles: :count',
        'intercepted' => 'Missiles intercepted: :count',
        'defenses' => 'Defenses hit:',
        'defense' => ':name: :destroyed destroyed, :after left',
    ],

    // ------------------------
    // Wreck field repair completed
    'wreck_field_repair_completed' => [
        'from' => 'System Message',
        'subject' => 'Repair completed',
        'body' => 'Your repair request on base :planet has been completed.
:ship_count ships have been put back into service.',
    ],
];
