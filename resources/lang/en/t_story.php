<?php

/*
 * The campaign of Captain Varga: what she says and what she asks for. Its rewards are in config/story.php.
 * Everything under "ui" is sent to the browser.
 */
return [
    // The first time that a player comes in. They answer whether they want her explanations.
    'welcome' => [
        'lines' => [
            'Varga here. Do you read me, commander?',
            'I’m Captain Elena Varga. Stratcom gave you an empty coast, and asked me to stop you losing it.',
            'Before we start, tell me one thing: have you ever run a base?',
        ],
        'beginner' => 'Good. Nobody is born knowing this, and those who say otherwise don’t last long. I won’t hold your hand: I give you missions, and you decide when to do them. Each one has its reward, so come and collect it.',
        'veteran' => 'Then I won’t waste your time. The missions are in your log, and that’s where your first resources come from. If you miss me, I’m on the radio.',
    ],
    'farewell' => [
        'We’re done. Here are 3,000 Influence and a week with the Chief of Staff, who queues your building work so you can sleep. The week doesn’t start until you press Activate, so keep it for when you need it.',
        'One last thing. I lost twelve ships that night, but we only found eleven at the bottom of the harbor. The other one sails under a black flag. If you ever see it, commander, tell me before you open fire.',
    ],

    'chapters' => [
        1 => [
            'name' => 'Lights on',
            'opening' => 'A base without electricity is a car park with a sea view. Let’s start there.',
            'closing' => 'The lights are on, and resources come in even while you sleep. Enjoy it. It’s the last thing here that will happen by itself.',
        ],
        2 => [
            'name' => 'A growing base',
            'opening' => 'Right now everything takes you too long. Let’s fix that.',
            'closing' => 'This is starting to look like a base. Unfortunately, it looks like one from the outside too.',
        ],
        3 => [
            'name' => 'Out to sea',
            'opening' => 'You have a coast, resources and neighbors. Sooner or later, someone will add those up. And keep upgrading the Mine, the Electronics Plant and the Refinery, even when I don’t ask. My rewards will start a fleet. They won’t feed one.',
            'closing' => 'Now you have a fleet. Rule number one: a ship in port is a target. Trust me on this.',
        ],
        4 => [
            'name' => 'Eyes on the map',
            'opening' => 'You can attack without looking first. The rest of us call those people “wreckage”.',
            'closing' => 'You know how to look before you shoot. That puts you ahead of half the coast.',
        ],
        5 => [
            'name' => 'First blood',
            'opening' => 'The Black Tide are sailors without pay and mercenaries without a war. They took the platforms that nobody cared to defend, and now they sell the fuel. They aren’t monsters. They won’t give it back if you ask nicely, either.',
            'closing' => 'That night I had forty minutes and twelve ships. I thought it was better to wait for dawn. You have just done better than I did.',
        ],
        6 => [
            'name' => 'Uncharted waters',
            'opening' => 'Past the last coast there are no charts worth trusting. There are things afloat, and some of them still have an owner.',
            'closing' => 'You’ve already gone further than most. And you came back, which is the part that counts.',
        ],
        7 => [
            'name' => 'A second flag',
            'opening' => 'If you have a single base, you have a single place to lose everything.',
            'closing' => 'Two flags. Now, if they hit you in one place, you have another one to be angry from.',
        ],
        8 => [
            'name' => 'High command',
            'opening' => 'You can produce, fight, and run away in time. All that’s left is to decide what kind of commander you want to be, and with whom.',
            'closing' => '',
        ],
    ],

    'objectives' => [
        'solar' => [
            'name' => 'Raise the Solar Park to level 2',
            'text' => 'Everything that produces uses electricity, so make it first and spend it later. You’ll find it at your Base, under Industry. Plenty of people do it the other way round, then ask me why nothing works.',
        ],
        'mine' => [
            'name' => 'Raise the Mine to level 2',
            'text' => 'It gives you Materials, and without Materials nothing gets built. Before each upgrade, check how much electricity it needs and how much you have left.',
        ],
        'electronics' => [
            'name' => 'Build the Electronics Plant',
            'text' => 'It makes Components, which you need for research and for almost every ship. They look like a luxury now. In a week you won’t have enough.',
        ],
        'refinery' => [
            'name' => 'Build the Refinery',
            'text' => 'Fuel moves your fleet, and nothing in these waters is worth more. A Refinery uses twice the electricity of a Mine, so raise the Solar Park to level 3 first.',
        ],
        'production' => [
            'name' => 'Check your production with electricity to spare',
            'text' => 'Open Production and compare what you generate with what you use. When electricity runs short, no single building shuts down: they all slow down together. It’s the silliest fault in the trade, and the most common.',
        ],
        'factory' => [
            'name' => 'Build the Factory',
            'text' => 'It shortens all building work at this base, and the first level already cuts it in half. The sooner you have it, the more time it saves. At level 2 it lets you open the Arsenal.',
        ],
        'laboratory' => [
            'name' => 'Build the Laboratory',
            'text' => 'Without it there is no research, and without research your fleet is a rowing boat with a flag. Bear in mind that it can’t do research while it is being upgraded.',
        ],
        'research' => [
            'name' => 'Start a research',
            'text' => 'I suggest Energy Engineering, because it opens the way to engines. What you research works at all your bases, and only one research runs at a time. Choose calmly, but choose: an idle Laboratory costs money too.',
        ],
        'storage' => [
            'name' => 'Expand a storage building',
            'text' => 'Every resource has a limit, and when storage is full, production stops. Start with the Materials Depot, which usually fills first. Always check how long is left before you go to bed.',
        ],
        'arsenal' => [
            'name' => 'Build the Arsenal',
            'text' => 'Ships come out of it, and so do defenses. It needs a level 2 Factory. It builds nothing while it is being upgraded, so don’t start an upgrade when you need an order in a hurry.',
        ],
        'defense' => [
            'name' => 'Build your first defense',
            'text' => 'The Infantry Trench is cheap and only needs an Arsenal. Defenses can’t move, but about seven in ten are usually repaired after a battle. They won’t win a war. They will make your neighbor look for an easier coast.',
        ],
        'patrol' => [
            'name' => 'Build a Patrol Boat',
            'text' => 'Research Conventional Engines, then order it at the Arsenal. It’s small, cheap and noisy, and in a group it is more trouble than it looks. I started with one. It leaked.',
        ],
        'supply' => [
            'name' => 'Build a Supply Ship',
            'text' => 'A Patrol Boat carries barely 50 units of cargo. This one carries 5,000. Use it to move resources between your bases and to bring loot home. It also gets your resources out of the base when someone comes for them, but we’ll talk about that.',
        ],
        'drone' => [
            'name' => 'Build a Recon Drone',
            'text' => 'It takes an Arsenal, Conventional Engines and Intelligence. It’s cheap, very fast, and nobody is on board. Build a few, because some won’t come back.',
        ],
        'map' => [
            'name' => 'Open the map of your region',
            'text' => 'You’ll see who lives nearby, which locations are free and where there is wreckage. The closest ones will be your allies or your problems. Better work out which is which before they do.',
        ],
        'scout' => [
            'name' => 'Scout a base or a platform',
            'text' => 'Pick a target on the map and send drones. If it’s another commander’s base, they will know you were there. If it’s a Black Tide platform, nobody will complain: there is a small one nearby that only you can see, and you’ll want it for what comes next.',
        ],
        'report' => [
            'name' => 'Read the report',
            'text' => 'It’s in Reports, under Recon. It shows the resources and, if you sent enough drones, the ships and defenses that guard them. If something is missing, that doesn’t mean it isn’t there: it means you didn’t see it. Send more drones or improve Intelligence.',
        ],
        'platform' => [
            'name' => 'Defeat the pirates on the platform',
            'text' => 'Send about ten Patrol Boats, and a Supply Ship to bring back the Fuel. You can win with fewer, but I don’t like betting with other people’s crews. You only take what fits in your holds.',
        ],
        'battle' => [
            'name' => 'Read the combat report',
            'text' => 'It’s in Reports, under Combat. See what you lost, what they lost and in which round it was decided. If you only read the word “victory”, you learn nothing. I had a drawer full of victories.',
        ],
        'salvage' => [
            'name' => 'Salvage the wreckage',
            'text' => 'Part of what sinks can be used again, and it belongs to whoever gets there first, whether they fought or not. You need a Salvage Ship, and yours is still a long way off, so have one of mine. Treat it well. It’s ugly, but it has paid a lot of bills.',
        ],
        'recall' => [
            'name' => 'Order a fleet to turn back',
            'text' => 'Open a fleet on its way out and press Recall fleet. It takes as long to come back as it has been sailing, and the fuel for the trip is gone. You can do it until the fleet gets there. It looks like a detail. It’s what would have saved me.',
        ],
        'drill' => [
            'name' => 'Drill: save your fleet',
            'text' => 'The Black Tide wants revenge, and I’m going to pretend it’s already coming. It starts when you say so, and if it goes wrong you lose nothing.',
            'steps' => [
                'Load your ships with all the resources they can carry.',
                'Send them all out before the attack arrives. With the Salvage Ship in the group, they can go for the wreckage of the platform. Later on, an expedition or another base of yours will do as well.',
                'When the attack is over, recall them.',
            ],
            'after' => 'Whoever attacks will find an empty port and little to steal. You can send the ships out without cargo, but then your resources stay exposed. Everything has a price: a fleet at sea doesn’t defend the base, and your defenses will fight alone. If you think you can win, stay. If not, leave, and don’t be ashamed of it.',
        ],
        'expeditions' => [
            'name' => 'Research Expeditionary Operations',
            'text' => 'It needs the Laboratory, Gas Turbines and Intelligence, so prepare in good time. It lets you explore the open sea, and run a second base as well. It’s expensive. It’s the kind that pays for itself.',
        ],
        'expedition' => [
            'name' => 'Send an expedition',
            'text' => 'The destination is the open sea, past the last location of a region. You may come back with resources, ships or Influence, with empty hands, or with pirates behind you. Now and then nobody comes back, so don’t send anything you can’t afford to lose. While it explores, your fleet isn’t in port either, but you can no longer recall it.',
        ],
        'market' => [
            'name' => 'Visit the Market',
            'text' => 'There are auctions, imports and merchants who swap what you have too much of for what you lack. Calling a merchant costs Influence, so do it for large amounts. Looking is free. Haggling with an auctioneer is a waste of breath.',
        ],
        'item' => [
            'name' => 'Use the item I’m giving you',
            'text' => 'It’s a bronze Construction Crew: it takes 30 minutes off a building. Start the work, then use it from the order itself or from the Shop. Spend it on a long job, because any time left over is lost.',
        ],
        'assault' => [
            'name' => 'Build an Amphibious Assault Ship',
            'text' => 'It takes a level 4 Arsenal and level 3 Gas Turbines. It’s expensive and makes only one trip: what it carries becomes your new base. It’s the only ship I’m glad never to see again.',
        ],
        'climates' => [
            'name' => 'Compare the climates on the map',
            'text' => 'Temperate has no drawbacks and leaves more room to build. Arid gives more Fuel and better solar power, at the cost of Components. Arctic gives more Components, but its Solar Parks are weak and everything uses more electricity. The best one is the one that makes what you’re short of.',
        ],
        'base' => [
            'name' => 'Establish your second base',
            'text' => 'Choose a free location and send the ship to Establish Base. Fill its hold before it leaves, because that cargo stays at the new base. Close to home, your bases can help each other. Far away, you get another climate and longer trips. If you want one more later, improve Expeditionary Operations.',
        ],
        'resources' => [
            'name' => 'Send it resources',
            'text' => 'With Transport, the ships deliver their cargo and come back. With Deployment they stay there, which makes it another good shelter when someone comes for your fleet. A new base eats a lot and never says thank you.',
        ],
        'class' => [
            'name' => 'Choose your class',
            'text' => 'Industrialist, if you live off production and trade. Commodore, if you live off your fleet. Navigator, if you would rather research and explore. The first choice is free and changing it costs a lot of Influence, so think it over. Your fleets have to be home when you choose.',
        ],
        'alliance' => [
            'name' => 'Join an alliance or found one',
            'text' => 'Allies can defend your base and attack with you. They are also good for something more important: waking you up at three in the morning. No ally woke me. The noise did.',
        ],
        'comrade' => [
            'name' => 'Add a comrade',
            'text' => 'Search for them by name and send a request. You don’t need to be in the same alliance to defend each other or attack together. Pick someone who answers.',
        ],
        'officers' => [
            'name' => 'Meet the five officers',
            'text' => 'Each one improves part of your command for a while, in exchange for Influence. You don’t need them to play well. But there is one I want you to try, and the first week is on me.',
        ],
    ],

    'claim' => [
        'not_available' => 'This reward is no longer waiting.',
    ],

    'officer' => [
        'not_available' => 'You have already activated this week.',
    ],

    'drill' => [
        'no_ships' => 'You need a ship in port for the drill.',
        'running' => 'The drill has already started.',
    ],

    'ui' => [
        'title' => 'Captain Varga’s campaign',
        'guide' => 'Captain Elena Varga',
        'tab_story' => 'Campaign',
        'tab_missions' => 'Missions',
        'tab_pass' => 'Pass',
        'chapter' => 'Chapter :number',
        'progress' => ':done of :total',
        'chapter_reward' => 'Chapter reward',
        'objective_reward' => 'Reward',
        'final_reward' => 'Campaign reward',
        'officer_week' => 'Chief of Staff, one week',
        'done' => 'Done.',
        'any_order' => 'In any order.',
        'go' => 'Go',
        'paused' => 'The campaign waits for you while you are on vacation.',
        'finished' => 'Campaign finished',
        'news' => 'Mission complete: :name',
        'news_chapter' => 'Chapter finished: :name',
        'officer_note' => 'The week starts when you press Activate.',
        'officer_used' => 'The week with the Chief of Staff has already been used.',
        'officer_start' => 'Activate',
        'officer_question' => 'Start the week now?',
        'officer_until' => 'Would work until',
        'officer_started' => 'The Chief of Staff is at work',
        'officer_wait' => 'Not yet',
        'drill' => 'Drill',
        'drill_start' => 'Start the drill',
        'drill_again' => 'Try again',
        'drill_started' => 'Drill started. The attack arrives in :minutes minutes',
        'drill_running' => 'The attack arrives in',
        'drill_send' => 'Send the fleet out',
        'drill_saved' => 'Drill passed: the port was empty',
        'drill_caught' => 'The attack found your fleet in port',
        'drill_ships' => 'Ships in port',
        'drill_exposed' => 'Resources they would have taken',
        'drill_no_loss' => 'You have not lost anything. You can try again whenever you want.',
        'drill_fake' => 'This attack is a drill. Nothing will be lost.',
        'drill_recall' => 'The attack is over. You can recall your fleet now.',
        'answer_beginner' => 'This is my first base',
        'answer_beginner_use' => 'Varga guides you and explains each mission',
        'answer_veteran' => 'I’ve done this before',
        'answer_veteran_use' => 'Same missions and rewards, no explanations',
        'first_mission' => 'See my first mission',
        'to_base' => 'To the base',
        'skip' => 'Skip',
        'continue' => 'Continue',
        'claim' => 'Collect',
        'claimed' => 'Collected',
        'claim_note' => 'Your reward is waiting.',
        'collected' => 'Reward collected',
        'log' => 'Varga’s missions',
        'log_waiting' => 'Varga’s missions, :count to collect',
        'log_open' => 'Open the log',
        'log_close' => 'Close',
        'others' => 'To collect',
        'order' => 'Mission order',
        'fulfilled' => 'Complete',
        'route' => 'Campaign route',
        'guide_on' => 'Varga is guiding you',
        'guide_off' => 'Varga is silent',
        'guide_ask_on' => 'Ask her to guide you',
        'guide_ask_off' => 'Ask for silence',
    ],
];
