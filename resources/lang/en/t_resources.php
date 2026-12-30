<?php

return [
    // -------------------------------------------------------------------------
    // Resource buildings (from BuildingObjects.php)
    // -------------------------------------------------------------------------

    'metal_mine' => [
        'title'            => 'Mine',
        'description'      => 'Mines produce Materials, the basic resource behind every building, ship and defense.',
        'description_long' => 'Mines dig up the ore, coal and stone that become steel, concrete and structural parts. Materials are the most widely used resource, so a steady output matters from the first day of a new base. Every upgrade widens the pit and raises production, but also increases the Electricity needed to run at full capacity. Because Materials are plentiful, they have the lowest trading value of all resources.',
    ],

    'crystal_mine' => [
        'title'            => 'Electronics Plant',
        'description'      => 'Electronics Plants produce Components, used for circuits, guidance systems and special alloys.',
        'description_long' => 'The Electronics Plant manufactures circuits, sensors and high-grade alloys. Almost every ship and building needs Components, and research depends on them. Production requires considerably more Electricity than a Mine, which makes Components more valuable than Materials. Every upgrade adds production lines and raises output.',
    ],

    'deuterium_synthesizer' => [
        'title'            => 'Refinery',
        'description'      => 'Refineries process crude oil into Fuel for ships, power plants and research.',
        'description_long' => 'The Refinery turns crude oil into Fuel. Fuel is scarce and expensive to produce, and it is needed to move fleets, run Thermal Power Plants, operate the Long-Range Radar and carry out advanced research. The crude comes from oil wells, and arid continents have the richest fields. Every upgrade adds distillation capacity and raises output.',
    ],

    'solar_plant' => [
        'title'            => 'Solar Park',
        'description'      => 'Solar Parks supply Electricity. All production buildings need Electricity to operate.',
        'description_long' => 'Rows of photovoltaic panels feed the power grid of the base. A Solar Park uses no Fuel and is the main source of Electricity for a young base. Every upgrade adds more panels and increases the supply available to Mines, Electronics Plants and Refineries.',
    ],

    'fusion_plant' => [
        'title'            => 'Thermal Power Plant',
        'description'      => 'The Thermal Power Plant burns Fuel to produce large amounts of Electricity.',
        'description_long' => 'The Thermal Power Plant burns Fuel to drive steam turbines. It takes up little space for the Electricity it delivers, but it needs a constant supply of Fuel.

Larger plants burn more Fuel and produce more Electricity per hour. Output can be increased further by researching Energy Engineering.

The Electricity production of the Thermal Power Plant is calculated as follows:
30 * [Level Thermal Power Plant] * (1.05 + [Level Energy Engineering] * 0.01) ^ [Level Thermal Power Plant]',
    ],

    'metal_store' => [
        'title'            => 'Materials Depot',
        'description'      => 'Provides storage for surplus Materials.',
        'description_long' => 'Surplus Materials are kept in this large open depot. Every upgrade increases the amount that can be stored. When the depot is full, the Mine stops producing.

The Materials Depot protects a certain percentage of the daily production of the Mine (max. 10 percent).',
    ],

    'crystal_store' => [
        'title'            => 'Components Warehouse',
        'description'      => 'Provides storage for surplus Components.',
        'description_long' => 'Components are sensitive to dust and salt air, so they are kept in climate-controlled warehouses. Every upgrade increases the amount that can be stored. When the warehouse is full, the Electronics Plant stops producing.

The Components Warehouse protects a certain percentage of the daily production of the Electronics Plant (max. 10 percent).',
    ],

    'deuterium_store' => [
        'title'            => 'Fuel Tanks',
        'description'      => 'Large tanks for storing refined Fuel.',
        'description_long' => 'Fuel is piped from the Refinery into these tanks and kept there until it is needed. Every upgrade increases the total capacity. When the tanks are full, the Refinery stops producing.

The Fuel Tanks protect a certain percentage of the daily production of the Refinery (max. 10 percent).',
    ],

    // -------------------------------------------------------------------------
    // Station / Facilities objects (from StationObjects.php)
    // -------------------------------------------------------------------------

    'robot_factory' => [
        'title'            => 'Factory',
        'description'      => 'The Factory supplies machinery and prefabricated parts. Each level increases the construction speed of buildings.',
        'description_long' => 'The Factory builds cranes, excavators and prefabricated sections for construction crews. Every upgrade delivers better machinery and shortens the time needed to construct and upgrade buildings.',
    ],

    'shipyard' => [
        'title'            => 'Arsenal',
        'description'      => 'All ships, support units and defenses are built in the Arsenal.',
        'description_long' => 'The Arsenal combines dry slipways, weapons workshops and assembly halls. It builds the ships of your fleet as well as the defenses of the base. Every upgrade gives access to more advanced units and shortens production times. An Industrial Complex at the same base speeds up production dramatically.',
    ],

    'research_lab' => [
        'title'            => 'Laboratory',
        'description'      => 'A Laboratory is required to research new technologies.',
        'description_long' => 'Engineers and scientists develop new technologies in the Laboratory and improve existing ones. Every upgrade shortens research times and opens up further fields of research. Results are shared with all your bases as soon as a project is finished.',
    ],

    'alliance_depot' => [
        'title'            => 'Allied Supply Depot',
        'description'      => 'The Allied Supply Depot provides Fuel to friendly fleets that are helping to defend the base.',
        'description_long' => 'The Allied Supply Depot provides Fuel to friendly fleets stationed off the base to help with its defense. Every upgrade increases the amount of Fuel per hour that can be delivered to a stationed fleet.',
    ],

    'missile_silo' => [
        'title'            => 'Missile Silo',
        'description'      => 'Missile Silos are used to store missiles.',
        'description_long' => 'Missile Silos are used to build, store and launch Ballistic Missiles and Interceptor Missiles. Each level provides room for five Ballistic Missiles or ten Interceptor Missiles. One Ballistic Missile takes up the same space as two Interceptor Missiles. Both types can be stored in the same silo in any combination.',
    ],

    'nano_factory' => [
        'title'            => 'Industrial Complex',
        'description'      => 'The peak of industrial automation. Each level cuts the construction time of buildings, ships and defenses.',
        'description_long' => 'The Industrial Complex links automated production lines, heavy presses and its own logistics network. It is extremely expensive, but nothing else has a comparable effect: every upgrade significantly reduces the time needed for buildings, ships and defenses.',
    ],

    'terraformer' => [
        'title'            => 'Land Reclamation',
        'description'      => 'Land Reclamation increases the usable area of a base.',
        'description_long' => 'Every base eventually runs out of room. Dredgers and pumping stations move sand and rock from the seabed to create solid ground along the coast, which requires tremendous amounts of Electricity.

Each level of Land Reclamation creates 5 building plots and occupies one plot itself. Every 2 levels you will receive 1 bonus plot.

Once built, Land Reclamation cannot be dismantled.',
    ],

    'space_dock' => [
        'title'            => 'Dry Dock',
        'description'      => 'Damaged ships can be repaired in the Dry Dock.',
        'description_long' => 'The Dry Dock makes it possible to repair ships that were lost in battle and left a damaged fleet behind. Repairs take a maximum of 12 hours, but it takes at least 30 minutes until the ships can be put back into service.

Repairs must begin within 3 days of the battle. The repaired ships must be returned to duty manually after completion of the repairs. If this is not done, individual ships of any type will be returned to service after 3 days.

A damaged fleet only appears if more than 150,000 units have been destroyed, including your own ships which took part in the combat with a value of at least 5% of the ship points.

Since the Dry Dock floats off the coast, it does not require a building plot.',
    ],

    'lunar_base' => [
        'title'            => 'Aerospace Center',
        'description'      => 'A Strategic Outpost has no usable ground of its own. The Aerospace Center provides the room for further facilities.',
        'description_long' => 'A Strategic Outpost starts out as little more than a foothold. The Aerospace Center adds runways, hangars, power and living quarters, and is required before any advanced facility can be set up. Each level provides three building plots and occupies one plot itself.
Once built, the Aerospace Center cannot be torn down.',
    ],

    'sensor_phalanx' => [
        'title'            => 'Long-Range Radar',
        'description'      => 'The Long-Range Radar detects and tracks the fleets of other players. Each level increases its range.',
        'description_long' => 'The Long-Range Radar follows ship movements far beyond the horizon. A powerful computer filters the echoes and shows every fleet travelling to or from the observed base. Each scan consumes 5,000 Fuel to run the generators.
To use the Long-Range Radar, click on any base on the World Map within its range.',
    ],

    'jump_gate' => [
        'title'            => 'Rapid Deployment Hub',
        'description'      => 'Rapid Deployment Hubs can move even the largest fleet to another hub in no time.',
        'description_long' => 'The Rapid Deployment Hub keeps crews, escorts and sea lanes on permanent standby, so that entire fleets can be redeployed to another hub anywhere in the world without delay. No Fuel is required. After each deployment the hub needs some time to prepare for the next one. Resources cannot be transported this way. Every upgrade shortens the preparation time.',
    ],

    // -------------------------------------------------------------------------
    // Research objects (from ResearchObjects.php)
    // -------------------------------------------------------------------------

    'energy_technology' => [
        'title'            => 'Energy Engineering',
        'description'      => 'Efficient generation and distribution of Electricity is the basis for many new technologies.',
        'description_long' => 'Modern ships, laboratories and defenses depend on a reliable power supply. Each level of Energy Engineering improves the output of Thermal Power Plants and opens the way to more sophisticated technologies, ships and defenses.',
    ],

    'laser_technology' => [
        'title'            => 'Fire Control Systems',
        'description'      => 'Sensors and computers that find a target, track it and guide weapons onto it.',
        'description_long' => 'Fire Control Systems combine laser rangefinders, optics and ballistic computers so that weapons hit moving targets at long range. They are required for the first automated defenses and are an important basis for researching other weapon technologies.',
    ],

    'ion_technology' => [
        'title'            => 'Combat Engineering',
        'description'      => 'Combat Engineering allows for fortified positions and reduces the cost of tearing down buildings by 4% per level.',
        'description_long' => 'Combat engineers build protected positions, clear obstacles and demolish structures quickly and safely. Their methods are required for Entrenched Tanks and for the construction of Frigates. For each level, the cost of tearing down buildings is reduced by 4%.',
    ],

    'hyperspace_technology' => [
        'title'            => 'Naval Architecture',
        'description'      => 'Better hull designs make large warships possible and increase the cargo capacity of all ships.',
        'description_long' => 'Naval Architecture covers hull design, stability and internal layout. It is the basis for Nuclear Propulsion and for the largest warships. Each level increases the cargo capacity of your ships by 5% of the base value.',
    ],

    'plasma_technology' => [
        'title'            => 'Materials Engineering',
        'description'      => 'Advanced alloys and composites allow for more powerful weapons and additionally optimise the production of Materials, Components and Fuel (1%/0.66%/0.33% per level).',
        'description_long' => 'Materials Engineering develops heat-resistant alloys, composites and catalysts. They are required for Missile Cruisers and Anti-Ship Missile Batteries, and they also make industrial production more efficient.

Production of Materials increases by 1%, production of Components by 0.66% and production of Fuel by 0.33% per level of Materials Engineering.',
    ],

    'combustion_drive' => [
        'title'            => 'Conventional Engines',
        'description'      => 'Improved diesel engines make some ships faster. Each level increases speed by 10 % of the base value.',
        'description_long' => 'Diesel engines are the oldest form of propulsion still in service. They are robust, cheap and easy to maintain, which makes them the first choice for small and simple units.

With each level of Conventional Engines, the speed of Supply Ships, Container Ships, Patrol Boats, Salvage Ships and Recon Drones is increased by 10% of the base value.',
    ],

    'impulse_drive' => [
        'title'            => 'Gas Turbines',
        'description'      => 'Gas turbines deliver high power at low weight and make some ships faster. Each level increases speed by 20 % of the base value.',
        'description_long' => 'Gas turbines reach full power within minutes and give medium-sized warships their high speed. With each level of Gas Turbines, the speed of Missile Cruisers, Frigates, Corvettes and Amphibious Assault Ships is increased by 20% of the base value. Supply Ships are refitted with Gas Turbines as soon as the technology reaches level 5, and Salvage Ships as soon as it reaches level 17.

Ballistic Missiles also travel farther with each level.',
    ],

    'hyperspace_drive' => [
        'title'            => 'Nuclear Propulsion',
        'description'      => 'Naval reactors give large warships enormous power. Each level increases their speed by 30 % of the base value.',
        'description_long' => 'A naval reactor supplies enough power to move the heaviest warships at high speed. Each level of Nuclear Propulsion increases the speed of the ships equipped with it (Attack Submarines, Destroyers, Helicopter Carriers, Supercarriers, Survey Ships and Command Cruisers) by 30% of the base value. Missile Cruisers are refitted with Nuclear Propulsion as soon as the technology reaches level 8, and Salvage Ships as soon as it reaches level 15.',
    ],

    'espionage_technology' => [
        'title'            => 'Intelligence',
        'description'      => 'Intelligence provides information about other bases and outposts.',
        'description_long' => 'Intelligence covers reconnaissance, signal analysis and counterintelligence. The more advanced it is, the more you learn about activities around you.
The difference between your own level and that of your opponent is crucial for Recon Drones. The higher your level, the more information a report contains and the smaller the chance that your drones are discovered. Sending more drones on one mission reveals more details about the target base, but also increases the chance of discovery.
Intelligence also improves the information you receive about foreign fleets. From level 2 onwards, the total number of attacking ships is displayed as well as the normal attack notification. From level 4 onwards, the types of attacking ships are shown as well, and from level 8 onwards the exact number of each type.
This technology is indispensable for planning an attack, as it tells you how well the target is defended. It should therefore be researched very early on.',
    ],

    'computer_technology' => [
        'title'            => 'Command Systems',
        'description'      => 'More fleets can be commanded at the same time. Each level of Command Systems increases the maximum number of fleets by one.',
        'description_long' => 'Fleets at sea are directed from the command center of their home base, which calculates routes, arrival times and speeds.
Each level of Command Systems makes it possible to direct one additional fleet. It should be developed continuously as your power grows.',
    ],

    'astrophysics' => [
        'title'            => 'Expeditionary Operations',
        'description'      => 'Expeditionary Operations allow ships to undertake long expeditions. Every second level allows you to establish an additional base.',
        'description_long' => 'Operating far from home requires supply chains, medical support and experienced crews. Expeditionary Operations make long expeditions into uncharted waters possible and allow you to expand your territory. For every two levels of this technology an additional base can be established.',
    ],

    'intergalactic_research_network' => [
        'title'            => 'Joint Research Network',
        'description'      => 'Researchers at different bases work together via this network.',
        'description_long' => 'The Joint Research Network links the Laboratories of your bases. Each level connects one additional Laboratory, starting with the most advanced ones, and their combined levels shorten research times.
In order to take part, each Laboratory must be able to conduct the research independently.',
    ],

    'graviton_technology' => [
        'title'            => 'Strategic Weapons',
        'description'      => 'Strategic Weapons have enough destructive power to eliminate entire outposts.',
        'description_long' => 'The Strategic Weapons programme develops warheads powerful enough to wipe out whole fleets and even a Strategic Outpost. Enriching the necessary material takes no resources from your depots, but it requires an enormous supply of Electricity all at once. Strategic Weapons are required to build a Supercarrier.',
    ],

    'weapon_technology' => [
        'title'            => 'Ballistics',
        'description'      => 'Ballistics makes weapon systems more effective. Each level increases the attack strength of units by 10 % of the base value.',
        'description_long' => 'Ballistics improves propellants, warheads and barrels. Each level increases the attack strength of all your ships and defenses by 10% of the base value, which makes it a key technology for attackers and defenders alike.',
    ],

    'shielding_technology' => [
        'title'            => 'Defensive Systems',
        'description'      => 'Defensive Systems intercept enemy fire before it hits. Each level increases the shield strength of ships and defenses by 10 % of the base value.',
        'description_long' => 'Decoys, jammers and close-in weapons stop part of the incoming fire before it reaches its target. This protection is called the shield value of a unit and is restored after every round of combat. Each level of Defensive Systems increases the shield value of all your ships and defenses by 10% of the base value.',
    ],

    'armor_technology' => [
        'title'            => 'Armor',
        'description'      => 'Special alloys improve the armor of ships and defenses. Each level increases its effectiveness by 10 %.',
        'description_long' => 'Layered steel, ceramics and composite plates protect the crew and the vital systems of a unit. Each level of Armor increases the structural integrity of all your ships and defenses by 10% of the base value.',
    ],

    // ---- Civil Ships ----

    'small_cargo' => [
        'title'            => 'Supply Ship',
        'description'      => 'The Supply Ship is an agile vessel which can quickly transport resources to other bases.',
        'description_long' => 'The Supply Ship gives up armor and weapons in favour of cargo space. It should therefore only be sent into battle when accompanied by warships.

As soon as Gas Turbines reach level 5, Supply Ships are refitted with them and travel with an increased base speed.',
    ],

    'large_cargo' => [
        'title'            => 'Container Ship',
        'description'      => 'The Container Ship has five times the cargo capacity of a Supply Ship.',
        'description_long' => 'The Container Ship was built to move large amounts of resources at a reasonable cost. A few of them replace an entire convoy of Supply Ships.

To make the most of the hull, it has hardly any weapons or armor. It is the most economical way to supply your bases and to bring home the spoils of a successful attack, but it needs a strong escort.',
    ],

    'colony_ship' => [
        'title'            => 'Amphibious Assault Ship',
        'description'      => 'This ship can establish a new base at a vacant location.',
        'description_long' => 'The Amphibious Assault Ship carries troops, construction crews and everything needed to secure a stretch of coast. When it arrives at a vacant location, its crew and equipment become the core of the new base, so the ship is used up in the process.

The maximum number of bases is determined by your progress in Expeditionary Operations. Every two levels allow you to establish one additional base.',
    ],

    'recycler' => [
        'title'            => 'Salvage Ship',
        'description'      => 'Salvage Ships are the only support ships able to recover the wreckage left near a base after combat.',
        'description_long' => 'Large naval battles leave thousands of tons of valuable Materials and Components in the water. Ordinary cargo ships cannot work among drifting wreckage. The Salvage Ship has heavy cranes, divers and a reinforced hull, and brings the recovered resources back to base.

Salvage Ships are refitted with Gas Turbines as soon as the technology reaches level 17, and with Nuclear Propulsion as soon as it reaches level 15.',
    ],

    'espionage_probe' => [
        'title'            => 'Recon Drone',
        'description'      => 'Recon Drones are small, fast aircraft that provide data on fleets and bases over great distances.',
        'description_long' => 'Recon Drones cover vast distances in very little time. Over the target they collect images and signals and transmit a report back to your command center. The transmission can be detected, however, and the drones can be shot down before they return.',
    ],

    'solar_satellite' => [
        'title'            => 'Floating Solar Array',
        'description'      => 'Floating Solar Arrays are simple platforms of solar panels, moored off the base. They supply Electricity without using Fuel or building plots.',
        'description_long' => 'Floating Solar Arrays are moored in sheltered water and connected to the base by cable. Their output depends on the climate: arid continents produce more Electricity per platform, and arctic ones considerably less.
They are cheap and can solve many supply problems. But beware: Floating Solar Arrays are easily destroyed in battle.',
    ],

    'crawler' => [
        'title'            => 'Engineering Vehicle',
        'description'      => 'Engineering Vehicles increase the production of Materials, Components and Fuel at their base by 0.02% each. As an Industrialist, production also increases. The maximum total bonus depends on the overall level of your production buildings.',
        'description_long' => 'The Engineering Vehicle is a heavy tracked vehicle that supports Mines, Electronics Plants and Refineries. It is not particularly robust and never leaves its base. Each Engineering Vehicle increases the production of Materials, Components and Fuel by 0.02%. As an Industrialist, production also increases. The maximum total bonus depends on the overall level of your production buildings.',
    ],

    'pathfinder' => [
        'title'            => 'Survey Ship',
        'description'      => 'The Survey Ship is a quick and agile vessel, purpose-built for expeditions into uncharted waters.',
        'description_long' => 'The Survey Ship was designed for members of the Navigator class. Sonar, deep-sea equipment and a large hold make it the ideal ship for expeditions, where it finds resources that others would miss and can recover wreckage on site. It combines high speed with good cargo capacity.',
    ],

    // ---- Military Ships ----

    'light_fighter' => [
        'title'            => 'Patrol Boat',
        'description'      => 'The Patrol Boat is the first warship every commander builds. It is fast and cheap, but vulnerable on its own.',
        'description_long' => 'The Patrol Boat is the first warship every commander builds. It is fast and cheap, but vulnerable on its own. In large numbers, Patrol Boats become a serious threat and draw fire away from more valuable ships. They are often the first escort for Supply Ships and Container Ships on raids against lightly defended bases.',
    ],

    'heavy_fighter' => [
        'title'            => 'Corvette',
        'description'      => 'The Corvette is better armored and has a higher attack strength than the Patrol Boat.',
        'description_long' => 'The Corvette is the smallest true warship of the fleet and the first to be driven by Gas Turbines. The new engines raised the price, but left more power for weapons and defensive systems.

It is larger than the Patrol Boat, with a thicker hull and stronger weapons, and serves as an escort until Frigates become available.',
    ],

    'cruiser' => [
        'title'            => 'Frigate',
        'description'      => 'Frigates are armored almost three times as heavily as Corvettes and have more than twice the firepower. In addition, they are very fast.',
        'description_long' => 'The Frigate was developed as an answer to large groups of Patrol Boats and to simple coastal defenses. Its rapid-firing guns can engage several of these targets in a single round of combat.

Frigates are armored almost three times as heavily as Corvettes, have more than twice their firepower and are among the fastest warships at sea. Against Heavy Artillery and Anti-Ship Missile Batteries, however, they are quickly outmatched.',
    ],

    'battle_ship' => [
        'title'            => 'Destroyer',
        'description'      => 'Destroyers form the backbone of a fleet. Their firepower, speed and range make them opponents to be taken seriously.',
        'description_long' => 'The Destroyer was built to hold its own in the largest battles. It combines powerful weapons, solid armor and Nuclear Propulsion with enough cargo space to bring back resources from a raid. It is the backbone of every attacking fleet.',
    ],

    'battlecruiser' => [
        'title'            => 'Attack Submarine',
        'description'      => 'The Attack Submarine is highly specialized in the interception of hostile fleets.',
        'description_long' => 'The Attack Submarine approaches unseen and strikes with heavy torpedoes. It is particularly deadly against Destroyers, Frigates, Corvettes and cargo ships. To make room for torpedoes and the reactor, cargo space had to be reduced, but it consumes comparatively little Fuel. It has no special advantage against coastal defenses.',
    ],

    'bomber' => [
        'title'            => 'Missile Cruiser',
        'description'      => 'The Missile Cruiser was developed especially to destroy the defenses of a base.',
        'description_long' => 'As coastal defenses became stronger, fleets needed a ship that could break them. The Missile Cruiser carries guided missiles for precise strikes against targets on land and can destroy several defenses in a single round of combat.

It is slow at first. As soon as Nuclear Propulsion reaches level 8, the Missile Cruiser is refitted and travels at a higher speed.',
    ],

    'destroyer' => [
        'title'            => 'Helicopter Carrier',
        'description'      => 'The Helicopter Carrier hunts Attack Submarines and is one of the most powerful warships.',
        'description_long' => 'The Helicopter Carrier was developed to counter Attack Submarines. Its helicopters search wide areas with sonar and strike before a submarine can get close. With heavy armor and enormous firepower, it is one of the most feared ships at sea.

Its size makes it slow, and it costs significant amounts of Fuel to build and operate.',
    ],

    'deathstar' => [
        'title'            => 'Supercarrier',
        'description'      => 'The destructive power of the Supercarrier is unsurpassed.',
        'description_long' => 'The Supercarrier is the largest warship ever built, a floating base with thousands of crew. It moves so slowly that everyone can see it coming, but hardly anyone can stop it.

Armed with Strategic Weapons, it can destroy entire fleets and defenses, and is the only ship that can wipe out a Strategic Outpost. Only the most advanced powers are able to build a ship of this size.',
    ],

    'reaper' => [
        'title'            => 'Command Cruiser',
        'description'      => 'The Command Cruiser is a powerful warship specialized in aggressive raids and the recovery of wreckage.',
        'description_long' => 'The Command Cruiser is the flagship of the Commodore class. It leads the attack with heavy weapons and thick armor, and its reinforced holds allow it to recover part of the wreckage directly after a battle.',
    ],

    // ---- Defense ----

    'rocket_launcher' => [
        'title'            => 'Infantry Trench',
        'description'      => 'The Infantry Trench is a simple, cost-effective defensive option.',
        'description_long' => 'Infantry with portable rocket launchers, dug in along the coast. Infantry Trenches are cheap and require no research, which makes them well suited against small raids. Later on, large numbers of them draw enemy fire and give more powerful defenses time to do their work.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'light_laser' => [
        'title'            => 'Machine Gun Nest',
        'description'      => 'Heavy machine guns with automatic aiming cause more damage than infantry weapons.',
        'description_long' => 'The Machine Gun Nest combines heavy machine guns with a simple fire control system that tracks the target. It has more firepower and slightly better protection than an Infantry Trench, with the same structural integrity.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'heavy_laser' => [
        'title'            => 'Coastal Gun Battery',
        'description'      => 'The Coastal Gun Battery protects the approaches to the base with medium-calibre guns.',
        'description_long' => 'Medium-calibre guns behind solid concrete, directed by a shared fire control center. The Coastal Gun Battery is far more robust than a Machine Gun Nest and causes serious damage to light warships.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'gauss_cannon' => [
        'title'            => 'Heavy Artillery',
        'description'      => 'Heavy Artillery fires large-calibre shells over great distances.',
        'description_long' => 'Large-calibre guns whose shells can penetrate the armor of almost any ship. Heavy Artillery is expensive, but it forces even large warships to keep their distance.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'ion_cannon' => [
        'title'            => 'Entrenched Tank',
        'description'      => 'The Entrenched Tank is well protected and withstands far more fire than other defenses of its size.',
        'description_long' => 'A battle tank dug in up to its turret and covered by active protection systems. Its attack strength is modest, but its high shield value absorbs a great deal of enemy fire and protects the more powerful defenses behind it.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'plasma_turret' => [
        'title'            => 'Anti-Ship Missile Battery',
        'description'      => 'The Anti-Ship Missile Battery is the most powerful defense and surpasses even the Helicopter Carrier in firepower.',
        'description_long' => 'Mobile launchers with heavy sea-skimming missiles, linked to radar stations along the coast. A single hit can cripple a large warship. No other defense has comparable firepower, and few fleets attack a base that is protected by many of them.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'small_shield_dome' => [
        'title'            => 'Defensive Bunker',
        'description'      => 'The Defensive Bunker covers the entire base and absorbs a large amount of enemy fire.',
        'description_long' => 'A network of reinforced shelters and decoys that absorbs enemy fire which would otherwise hit the base. Weak attacks have no effect on it at all. Only one Defensive Bunker can be built per base.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'large_shield_dome' => [
        'title'            => 'Fortified Complex',
        'description'      => 'The Fortified Complex is the evolution of the Defensive Bunker and withstands significantly heavier attacks.',
        'description_long' => 'Deep underground installations, thick concrete and active protection systems make the Fortified Complex far stronger than a Defensive Bunker. Only one Fortified Complex can be built per base.

After a battle, there is up to a 70 % chance that failed defensive facilities can be returned to use.',
    ],

    'anti_ballistic_missile' => [
        'title'            => 'Interceptor Missiles',
        'description'      => 'Interceptor Missiles destroy attacking Ballistic Missiles.',
        'description_long' => 'Interceptor Missiles are the only protection against Ballistic Missiles. When a launch is detected, they are fired automatically and guided onto the incoming missile. Each Interceptor Missile destroys one incoming Ballistic Missile and is used up in the process.',
    ],

    'interplanetary_missile' => [
        'title'            => 'Ballistic Missiles',
        'description'      => 'Ballistic Missiles destroy enemy defenses.',
        'description_long' => 'Ballistic Missiles strike the defenses of a target from a great distance, without risking a fleet. Defenses destroyed by Ballistic Missiles cannot be repaired. The only way to counter them is with Interceptor Missiles.',
    ],

    // ---- Shop Booster Items ----

    'kraken' => [
        'title'       => 'Construction Crew',
        'description' => 'Reduces the building time of buildings currently under construction by <b>:duration</b>.',
    ],

    'detroid' => [
        'title'       => 'Extra Shift',
        'description' => 'Reduces the construction time of current Arsenal contracts by <b>:duration</b>.',
    ],

    'newtron' => [
        'title'       => 'Research Grant',
        'description' => 'Reduces research time for all research that is currently in progress by <b>:duration</b>.',
    ],

    'metal_booster' => [
        'title'       => 'Materials Booster',
        'description' => 'Raises the production of Materials at a base for some days.',
    ],

    'crystal_booster' => [
        'title'       => 'Components Booster',
        'description' => 'Raises the production of Components at a base for some days.',
    ],

    'deuterium_booster' => [
        'title'       => 'Fuel Booster',
        'description' => 'Raises the production of Fuel at a base for some days.',
    ],

    'armed_boat' => [
        'title' => 'Armed Boat',
        'description' => 'A fast open boat with a machine gun on the bow and whoever dares to climb in. One alone is not a threat, but they never come alone.',
    ],

    'trawler_mothership' => [
        'title' => 'Trawler Mothership',
        'description' => 'A rusty trawler with guns welded to its deck. It keeps the boats of the Black Tide supplied far from the coast and takes a lot of punishment.',
    ],

    'rpg_nest' => [
        'title' => 'RPG Nest',
        'description' => 'Several grenade launchers tied to a railing and fired at the same time. They rarely hit twice, but they hurt.',
    ],

    'heavy_machine_gun' => [
        'title' => 'Heavy Machine Gun',
        'description' => 'A heavy machine gun on a mount of scrap metal and sandbags. It covers the deck and the ladders of the platform.',
    ],

    'improvised_launcher' => [
        'title' => 'Improvised Rocket Launcher',
        'description' => 'Drill pipes welded to the base of a crane that fire homemade rockets. Nobody knows where they will land, not even their crew. Only the largest platforms have them.',
    ],
];
