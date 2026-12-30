<?php

/*
 * Spanish texts. What is missing here is shown in English.
 */
return [
    'metal_mine' => [
        'title' => 'Mina',
        'description' => 'Las minas producen Materiales, el recurso básico de todos los edificios, barcos y defensas.',
        'description_long' => 'Las minas extraen el mineral, el carbón y la piedra que se convierten en acero, hormigón y piezas estructurales. Los Materiales son el recurso más utilizado, así que una producción constante importa desde el primer día de una base nueva. Cada mejora amplía la explotación y aumenta la producción, pero también la Electricidad necesaria para funcionar a pleno rendimiento. Como los Materiales abundan, son el recurso con menor valor de cambio.',
    ],
    'crystal_mine' => [
        'title' => 'Planta electrónica',
        'description' => 'Las plantas electrónicas producen Componentes, usados en circuitos, sistemas de guiado y aleaciones especiales.',
        'description_long' => 'La planta electrónica fabrica circuitos, sensores y aleaciones de alta calidad. Casi todos los barcos y edificios necesitan Componentes, y la investigación depende de ellos. Producirlos requiere bastante más Electricidad que una mina, por eso los Componentes valen más que los Materiales. Cada mejora añade líneas de producción y aumenta el rendimiento.',
    ],
    'deuterium_synthesizer' => [
        'title' => 'Refinería',
        'description' => 'Las refinerías convierten el petróleo en Combustible para barcos, centrales e investigación.',
        'description_long' => 'La refinería transforma el petróleo en Combustible. Es escaso y caro de producir, y hace falta para mover flotas, alimentar las centrales térmicas, usar el radar de largo alcance e investigar tecnologías avanzadas. El crudo procede de pozos petrolíferos, y los continentes áridos tienen los yacimientos más ricos. Cada mejora añade capacidad de destilación y aumenta el rendimiento.',
    ],
    'solar_plant' => [
        'title' => 'Parque solar',
        'description' => 'Los parques solares suministran Electricidad. Todos los edificios de producción la necesitan para funcionar.',
        'description_long' => 'Filas de paneles fotovoltaicos alimentan la red eléctrica de la base. El parque solar no gasta Combustible y es la principal fuente de Electricidad de una base joven. Cada mejora añade paneles y aumenta el suministro para minas, plantas electrónicas y refinerías.',
    ],
    'fusion_plant' => [
        'title' => 'Central térmica',
        'description' => 'La central térmica quema Combustible para producir grandes cantidades de Electricidad.',
        'description_long' => "La central térmica quema Combustible para mover turbinas de vapor. Ocupa poco espacio para la Electricidad que entrega, pero necesita un suministro constante de Combustible.\n\nLas centrales más grandes queman más Combustible y producen más Electricidad por hora. El rendimiento aumenta aún más al investigar Ingeniería energética.\n\nLa producción de Electricidad de la central térmica se calcula así:\n30 * [Nivel de Central térmica] * (1,05 + [Nivel de Ingeniería energética] * 0,01) ^ [Nivel de Central térmica]",
    ],
    'metal_store' => [
        'title' => 'Depósito de materiales',
        'description' => 'Almacena los Materiales sobrantes.',
        'description_long' => "Los Materiales sobrantes se guardan en este gran depósito al aire libre. Cada mejora aumenta la cantidad que se puede almacenar. Cuando el depósito está lleno, la mina deja de producir.\n\nEl depósito de materiales protege una parte de la producción diaria de la mina (10% como máximo).",
    ],
    'crystal_store' => [
        'title' => 'Almacén de componentes',
        'description' => 'Almacena los Componentes sobrantes.',
        'description_long' => "Los Componentes son sensibles al polvo y al aire salino, así que se guardan en almacenes climatizados. Cada mejora aumenta la cantidad que se puede almacenar. Cuando el almacén está lleno, la planta electrónica deja de producir.\n\nEl almacén de componentes protege una parte de la producción diaria de la planta electrónica (10% como máximo).",
    ],
    'deuterium_store' => [
        'title' => 'Tanques de combustible',
        'description' => 'Grandes tanques para almacenar el Combustible refinado.',
        'description_long' => "El Combustible llega por tubería desde la refinería y se guarda en estos tanques hasta que hace falta. Cada mejora aumenta la capacidad total. Cuando los tanques están llenos, la refinería deja de producir.\n\nLos tanques de combustible protegen una parte de la producción diaria de la refinería (10% como máximo).",
    ],
    'robot_factory' => [
        'title' => 'Fábrica',
        'description' => 'La fábrica suministra maquinaria y piezas prefabricadas. Cada nivel acelera la construcción de edificios.',
        'description_long' => 'La fábrica produce grúas, excavadoras y módulos prefabricados para los equipos de construcción. Cada mejora proporciona mejor maquinaria y reduce el tiempo necesario para construir y mejorar edificios.',
    ],
    'shipyard' => [
        'title' => 'Arsenal',
        'description' => 'En el Arsenal se construyen todos los barcos, las unidades de apoyo y las defensas.',
        'description_long' => 'El Arsenal reúne gradas, talleres de armamento y naves de montaje. Construye los barcos de tu flota y también las defensas de la base. Cada mejora da acceso a unidades más avanzadas y reduce los tiempos de producción. Un complejo industrial en la misma base acelera la producción de forma drástica.',
    ],
    'research_lab' => [
        'title' => 'Laboratorio',
        'description' => 'Hace falta un laboratorio para investigar nuevas tecnologías.',
        'description_long' => 'En el laboratorio, ingenieros y científicos desarrollan nuevas tecnologías y mejoran las existentes. Cada mejora reduce los tiempos de investigación y abre nuevos campos. Los resultados se comparten con todas tus bases en cuanto termina un proyecto.',
    ],
    'alliance_depot' => [
        'title' => 'Depósito de suministros aliado',
        'description' => 'El depósito de suministros aliado abastece de Combustible a las flotas amigas que ayudan a defender la base.',
        'description_long' => 'El depósito de suministros aliado abastece de Combustible a las flotas amigas situadas frente a la base para ayudar en su defensa. Cada mejora aumenta la cantidad de Combustible por hora que se puede entregar a una flota.',
    ],
    'missile_silo' => [
        'title' => 'Silo de misiles',
        'description' => 'Los silos de misiles sirven para almacenar misiles.',
        'description_long' => 'En los silos se construyen, almacenan y lanzan misiles balísticos y misiles interceptores. Cada nivel ofrece espacio para cinco misiles balísticos o diez interceptores. Un misil balístico ocupa lo mismo que dos interceptores. Ambos tipos pueden guardarse en el mismo silo en cualquier combinación.',
    ],
    'nano_factory' => [
        'title' => 'Complejo industrial',
        'description' => 'La cima de la automatización industrial. Cada nivel recorta el tiempo de construcción de edificios, barcos y defensas.',
        'description_long' => 'El complejo industrial une líneas de producción automatizadas, prensas pesadas y su propia red logística. Es carísimo, pero nada tiene un efecto comparable: cada mejora reduce mucho el tiempo necesario para edificios, barcos y defensas.',
    ],
    'terraformer' => [
        'title' => 'Ganar terreno',
        'description' => 'Ganar terreno al mar aumenta la superficie útil de una base.',
        'description_long' => "Toda base acaba quedándose sin espacio. Dragas y estaciones de bombeo trasladan arena y roca del fondo marino para crear suelo firme en la costa, lo que exige enormes cantidades de Electricidad.\n\nCada nivel crea 5 parcelas y ocupa una de ellas. Cada 2 niveles recibes 1 parcela adicional.\n\nUna vez hecho, no se puede demoler.",
    ],
    'space_dock' => [
        'title' => 'Dique seco',
        'description' => 'En el dique seco se reparan los barcos dañados.',
        'description_long' => "El dique seco permite reparar los barcos perdidos en un combate que haya dejado una flota dañada. Las reparaciones duran 12 horas como máximo, pero pasan al menos 30 minutos hasta que los barcos pueden volver al servicio.\n\nLas reparaciones deben empezar en los 3 días siguientes a la batalla. Al terminar, hay que devolver los barcos al servicio manualmente. Si no se hace, volverán solos al cabo de 3 días.\n\nSolo aparece una flota dañada si se han destruido más de 150.000 unidades, incluidos tus propios barcos que participaron en el combate con un valor de al menos el 5% de los puntos de barcos.\n\nComo el dique seco flota frente a la costa, no ocupa ninguna parcela.",
    ],
    'lunar_base' => [
        'title' => 'Centro aeroespacial',
        'description' => 'Un puesto avanzado estratégico no tiene terreno útil propio. El centro aeroespacial aporta el espacio para más instalaciones.',
        'description_long' => "Un puesto avanzado estratégico empieza siendo poco más que una cabeza de playa. El centro aeroespacial añade pistas, hangares, energía y alojamientos, y es necesario antes de montar cualquier instalación avanzada. Cada nivel proporciona tres parcelas y ocupa una de ellas.\nUna vez construido, no se puede demoler.",
    ],
    'sensor_phalanx' => [
        'title' => 'Radar de largo alcance',
        'description' => 'El radar de largo alcance detecta y sigue las flotas de otros jugadores. Cada nivel aumenta su alcance.',
        'description_long' => "El radar de largo alcance sigue los movimientos de los barcos mucho más allá del horizonte. Un potente ordenador filtra los ecos y muestra todas las flotas que viajan hacia la base observada o desde ella. Cada barrido consume 5.000 de Combustible para alimentar los generadores.\nPara usarlo, elige en el mapa cualquier base que esté a su alcance.",
    ],
    'jump_gate' => [
        'title' => 'Centro de despliegue rápido',
        'description' => 'Los centros de despliegue rápido trasladan incluso la mayor flota a otro centro en un instante.',
        'description_long' => 'El centro de despliegue rápido mantiene tripulaciones, escoltas y rutas marítimas en alerta permanente, para que flotas enteras puedan trasladarse sin demora a otro centro en cualquier parte del mundo. No hace falta Combustible. Después de cada despliegue, el centro necesita un tiempo para preparar el siguiente. No se pueden transportar recursos de este modo. Cada mejora acorta la preparación.',
    ],
    'energy_technology' => [
        'title' => 'Ingeniería energética',
        'description' => 'Generar y distribuir la Electricidad con eficiencia es la base de muchas tecnologías nuevas.',
        'description_long' => 'Los barcos, laboratorios y defensas modernos dependen de un suministro eléctrico fiable. Cada nivel de Ingeniería energética mejora el rendimiento de las centrales térmicas y abre el camino a tecnologías, barcos y defensas más sofisticados.',
    ],
    'laser_technology' => [
        'title' => 'Sistemas de control de tiro',
        'description' => 'Sensores y ordenadores que encuentran un blanco, lo siguen y dirigen las armas hacia él.',
        'description_long' => 'Los sistemas de control de tiro combinan telémetros láser, ópticas y ordenadores balísticos para que las armas alcancen blancos móviles a gran distancia. Son necesarios para las primeras defensas automatizadas y una base importante para investigar otras tecnologías de armamento.',
    ],
    'ion_technology' => [
        'title' => 'Ingeniería de combate',
        'description' => 'La ingeniería de combate permite fortificar posiciones y reduce un 4% por nivel el coste de demoler edificios.',
        'description_long' => 'Los ingenieros de combate construyen posiciones protegidas, despejan obstáculos y demuelen estructuras con rapidez y seguridad. Sus métodos son necesarios para los tanques atrincherados y para construir fragatas. Cada nivel reduce un 4% el coste de demoler edificios.',
    ],
    'hyperspace_technology' => [
        'title' => 'Arquitectura naval',
        'description' => 'Mejores diseños de casco hacen posibles los grandes buques de guerra y aumentan la capacidad de carga de todos los barcos.',
        'description_long' => 'La arquitectura naval abarca el diseño del casco, la estabilidad y la distribución interior. Es la base de la Propulsión nuclear y de los mayores buques de guerra. Cada nivel aumenta la capacidad de carga de tus barcos un 5% del valor básico.',
    ],
    'plasma_technology' => [
        'title' => 'Ingeniería de materiales',
        'description' => 'Las aleaciones y los compuestos avanzados permiten armas más potentes y además optimizan la producción de Materiales, Componentes y Combustible (1%/0,66%/0,33% por nivel).',
        'description_long' => "La ingeniería de materiales desarrolla aleaciones resistentes al calor, compuestos y catalizadores. Son necesarios para los cruceros lanzamisiles y las baterías de misiles antibuque, y también hacen más eficiente la producción industrial.\n\nCada nivel aumenta un 1% la producción de Materiales, un 0,66% la de Componentes y un 0,33% la de Combustible.",
    ],
    'combustion_drive' => [
        'title' => 'Motores convencionales',
        'description' => 'Unos motores diésel mejores hacen más rápidos algunos barcos. Cada nivel aumenta la velocidad un 10% del valor básico.',
        'description_long' => "Los motores diésel son la forma de propulsión más antigua que sigue en servicio. Son robustos, baratos y fáciles de mantener, por eso son la primera opción para unidades pequeñas y sencillas.\n\nCada nivel de Motores convencionales aumenta la velocidad de los buques de suministros, portacontenedores, lanchas patrulleras, buques de salvamento y drones de reconocimiento un 10% del valor básico.",
    ],
    'impulse_drive' => [
        'title' => 'Turbinas de gas',
        'description' => 'Las turbinas de gas dan mucha potencia con poco peso y hacen más rápidos algunos barcos. Cada nivel aumenta la velocidad un 20% del valor básico.',
        'description_long' => "Las turbinas de gas alcanzan toda su potencia en minutos y dan a los buques de guerra medianos su gran velocidad. Cada nivel de Turbinas de gas aumenta la velocidad de los cruceros lanzamisiles, fragatas, corbetas y buques de asalto anfibio un 20% del valor básico. Los buques de suministros las incorporan en cuanto la tecnología llega al nivel 5, y los buques de salvamento al llegar al nivel 17.\n\nLos misiles balísticos también llegan más lejos con cada nivel.",
    ],
    'hyperspace_drive' => [
        'title' => 'Propulsión nuclear',
        'description' => 'Los reactores navales dan una potencia enorme a los grandes buques de guerra. Cada nivel aumenta su velocidad un 30% del valor básico.',
        'description_long' => 'Un reactor naval da potencia suficiente para mover los buques más pesados a gran velocidad. Cada nivel de Propulsión nuclear aumenta la velocidad de los barcos equipados con ella (submarinos de ataque, destructores, portahelicópteros, superportaaviones, buques de exploración y cruceros de mando) un 30% del valor básico. Los cruceros lanzamisiles la incorporan en cuanto la tecnología llega al nivel 8, y los buques de salvamento al llegar al nivel 15.',
    ],
    'espionage_technology' => [
        'title' => 'Inteligencia',
        'description' => 'La inteligencia proporciona información sobre otras bases y puestos avanzados.',
        'description_long' => "La inteligencia abarca el reconocimiento, el análisis de señales y la contrainteligencia. Cuanto más avanzada, más sabrás de lo que ocurre a tu alrededor.\nLa diferencia entre tu nivel y el de tu rival es decisiva para los drones de reconocimiento. Cuanto mayor sea tu nivel, más información contiene un informe y menos probable es que descubran tus drones. Enviar más drones en una misión revela más detalles de la base, pero también aumenta la probabilidad de que los descubran.\nLa inteligencia también mejora lo que sabes de las flotas extranjeras. A partir del nivel 2, el aviso de ataque incluye el número total de barcos. A partir del nivel 4 se ven también los tipos de barco, y desde el nivel 8, el número exacto de cada tipo.\nEsta tecnología es imprescindible para planear un ataque, porque te dice lo bien defendido que está el objetivo. Conviene investigarla muy pronto.",
    ],
    'computer_technology' => [
        'title' => 'Sistemas de mando',
        'description' => 'Permiten dirigir más flotas a la vez. Cada nivel aumenta en una el número máximo de flotas.',
        'description_long' => "Las flotas en el mar se dirigen desde el centro de mando de su base, que calcula rutas, llegadas y velocidades.\nCada nivel de Sistemas de mando permite dirigir una flota más. Conviene desarrollarlos sin pausa a medida que crece tu poder.",
    ],
    'astrophysics' => [
        'title' => 'Operaciones expedicionarias',
        'description' => 'Las operaciones expedicionarias permiten a los barcos emprender largas expediciones. Cada dos niveles puedes establecer una base más.',
        'description_long' => 'Operar lejos de casa exige cadenas de suministro, apoyo médico y tripulaciones con experiencia. Las operaciones expedicionarias hacen posibles las largas expediciones a aguas inexploradas y te permiten ampliar tu territorio. Por cada dos niveles de esta tecnología se puede establecer una base más.',
    ],
    'intergalactic_research_network' => [
        'title' => 'Red conjunta de investigación',
        'description' => 'Los investigadores de distintas bases trabajan juntos en esta red.',
        'description_long' => "La red conjunta de investigación conecta los laboratorios de tus bases. Cada nivel une un laboratorio más, empezando por los más avanzados, y la suma de sus niveles reduce los tiempos de investigación.\nPara participar, cada laboratorio debe ser capaz de realizar la investigación por sí solo.",
    ],
    'graviton_technology' => [
        'title' => 'Armas estratégicas',
        'description' => 'Las armas estratégicas tienen capacidad para destruir puestos avanzados enteros.',
        'description_long' => 'El programa de armas estratégicas desarrolla cabezas de guerra capaces de borrar del mapa flotas enteras e incluso un puesto avanzado estratégico. Enriquecer el material necesario no gasta recursos de tus depósitos, pero exige de golpe un suministro enorme de Electricidad. Son necesarias para construir un superportaaviones.',
    ],
    'weapon_technology' => [
        'title' => 'Balística',
        'description' => 'La balística hace más eficaces las armas. Cada nivel aumenta el ataque de las unidades un 10% del valor básico.',
        'description_long' => 'La balística mejora propulsores, cabezas de guerra y cañones. Cada nivel aumenta el ataque de todos tus barcos y defensas un 10% del valor básico, lo que la convierte en una tecnología clave tanto para atacantes como para defensores.',
    ],
    'shielding_technology' => [
        'title' => 'Sistemas defensivos',
        'description' => 'Los sistemas defensivos interceptan el fuego enemigo antes de que impacte. Cada nivel aumenta el escudo de barcos y defensas un 10% del valor básico.',
        'description_long' => 'Señuelos, perturbadores y armas de defensa cercana detienen parte del fuego antes de que alcance su objetivo. Esta protección es el escudo de una unidad y se restablece después de cada ronda de combate. Cada nivel de Sistemas defensivos aumenta el escudo de todos tus barcos y defensas un 10% del valor básico.',
    ],
    'armor_technology' => [
        'title' => 'Blindaje',
        'description' => 'Aleaciones especiales mejoran el blindaje de barcos y defensas. Cada nivel aumenta su eficacia un 10%.',
        'description_long' => 'Capas de acero, cerámica y compuestos protegen a la tripulación y los sistemas vitales de una unidad. Cada nivel de Blindaje aumenta el casco de todos tus barcos y defensas un 10% del valor básico.',
    ],
    'small_cargo' => [
        'title' => 'Buque de suministros',
        'description' => 'El buque de suministros es un barco ágil que lleva recursos a otras bases con rapidez.',
        'description_long' => "El buque de suministros renuncia a blindaje y armas a cambio de espacio de carga. Por eso solo debería entrar en combate acompañado de buques de guerra.\n\nEn cuanto las Turbinas de gas llegan al nivel 5, los buques de suministros las incorporan y navegan con mayor velocidad básica.",
    ],
    'large_cargo' => [
        'title' => 'Porta­contenedores',
        'description' => 'El portacontenedores tiene cinco veces la capacidad de carga de un buque de suministros.',
        'description_long' => "El portacontenedores se construyó para mover grandes cantidades de recursos a un coste razonable. Unos pocos sustituyen a todo un convoy de buques de suministros.\n\nPara aprovechar al máximo el casco, apenas lleva armas ni blindaje. Es la forma más económica de abastecer tus bases y de traer a casa el botín de un ataque, pero necesita una buena escolta.",
    ],
    'colony_ship' => [
        'title' => 'Buque de asalto anfibio',
        'description' => 'Este barco puede establecer una base nueva en una ubicación libre.',
        'description_long' => "El buque de asalto anfibio lleva tropas, equipos de construcción y todo lo necesario para asegurar un tramo de costa. Cuando llega a una ubicación libre, su tripulación y su equipo se convierten en el núcleo de la nueva base, por lo que el barco se consume en el proceso.\n\nEl número máximo de bases depende de tus Operaciones expedicionarias. Cada dos niveles puedes establecer una base más.",
    ],
    'recycler' => [
        'title' => 'Buque de salvamento',
        'description' => 'Los buques de salvamento son los únicos barcos de apoyo capaces de recuperar los restos que deja un combate cerca de una base.',
        'description_long' => "Las grandes batallas navales dejan en el agua miles de toneladas de valiosos Materiales y Componentes. Los cargueros normales no pueden trabajar entre restos a la deriva. El buque de salvamento tiene grúas pesadas, buzos y un casco reforzado, y lleva a la base los recursos recuperados.\n\nLos buques de salvamento incorporan Turbinas de gas cuando la tecnología llega al nivel 17, y Propulsión nuclear cuando llega al nivel 15.",
    ],
    'espionage_probe' => [
        'title' => 'Dron de reconocimiento',
        'description' => 'Los drones de reconocimiento son aeronaves pequeñas y rápidas que informan sobre flotas y bases a gran distancia.',
        'description_long' => 'Los drones de reconocimiento recorren enormes distancias en muy poco tiempo. Sobre el objetivo recogen imágenes y señales, y transmiten un informe a tu centro de mando. Sin embargo, la transmisión se puede detectar, y los drones pueden ser derribados antes de volver.',
    ],
    'solar_satellite' => [
        'title' => 'Plataforma solar flotante',
        'description' => 'Plataformas sencillas de paneles solares, amarradas frente a la base. Suministran Electricidad sin gastar Combustible ni parcelas.',
        'description_long' => "Las plataformas solares flotantes se amarran en aguas resguardadas y se conectan a la base por cable. Su rendimiento depende del clima: los continentes áridos producen más Electricidad por plataforma, y los árticos bastante menos.\nSon baratas y pueden resolver muchos problemas de suministro. Pero cuidado: se destruyen con facilidad en combate.",
    ],
    'crawler' => [
        'title' => 'Vehículo de ingenieros',
        'description' => 'Cada vehículo de ingenieros aumenta un 0,02% la producción de Materiales, Componentes y Combustible de su base. La clase Industrial aumenta además la producción. La bonificación máxima depende del nivel total de tus edificios de producción.',
        'description_long' => 'El vehículo de ingenieros es un pesado vehículo de cadenas que apoya a minas, plantas electrónicas y refinerías. No es especialmente robusto y nunca sale de su base. Cada uno aumenta un 0,02% la producción de Materiales, Componentes y Combustible. La clase Industrial aumenta además la producción. La bonificación máxima depende del nivel total de tus edificios de producción.',
    ],
    'pathfinder' => [
        'title' => 'Buque de exploración',
        'description' => 'El buque de exploración es un barco rápido y ágil, pensado para expediciones a aguas inexploradas.',
        'description_long' => 'El buque de exploración se diseñó para la clase Navegante. Su sonar, su equipo de aguas profundas y su gran bodega lo hacen ideal para las expediciones, donde encuentra recursos que otros pasarían por alto y puede recuperar restos sobre la marcha. Combina gran velocidad con buena capacidad de carga.',
    ],
    'light_fighter' => [
        'title' => 'Lancha patrullera',
        'description' => 'La lancha patrullera es el primer buque de guerra de todo comandante. Es rápida y barata, pero vulnerable si va sola.',
        'description_long' => 'La lancha patrullera es el primer buque de guerra de todo comandante. Es rápida y barata, pero vulnerable si va sola. En gran número se convierte en una amenaza seria y aleja el fuego de los barcos más valiosos. Suele ser la primera escolta de buques de suministros y portacontenedores en incursiones contra bases poco defendidas.',
    ],
    'heavy_fighter' => [
        'title' => 'Corbeta',
        'description' => 'La corbeta tiene mejor blindaje y más ataque que la lancha patrullera.',
        'description_long' => "La corbeta es el menor de los verdaderos buques de guerra y el primero impulsado por Turbinas de gas. Los nuevos motores subieron el precio, pero dejaron más potencia para armas y sistemas defensivos.\n\nEs mayor que la lancha patrullera, con un casco más grueso y armas más potentes, y sirve de escolta hasta que llegan las fragatas.",
    ],
    'cruiser' => [
        'title' => 'Fragata',
        'description' => 'Las fragatas tienen casi el triple de blindaje que las corbetas y más del doble de potencia de fuego. Además, son muy rápidas.',
        'description_long' => "La fragata se desarrolló como respuesta a los grandes grupos de lanchas patrulleras y a las defensas costeras sencillas. Sus cañones de tiro rápido pueden batir varios de estos blancos en una sola ronda de combate.\n\nTiene casi el triple de blindaje que una corbeta, más del doble de su potencia de fuego y está entre los buques de guerra más rápidos. Frente a la artillería pesada y las baterías de misiles antibuque, sin embargo, queda pronto superada.",
    ],
    'battle_ship' => [
        'title' => 'Destructor',
        'description' => 'Los destructores son la columna vertebral de una flota. Su potencia de fuego, velocidad y alcance los convierten en rivales serios.',
        'description_long' => 'El destructor se construyó para resistir en las mayores batallas. Combina armas potentes, un blindaje sólido y Propulsión nuclear con espacio suficiente para traer recursos de una incursión. Es la columna vertebral de toda flota de ataque.',
    ],
    'battlecruiser' => [
        'title' => 'Submarino de ataque',
        'description' => 'El submarino de ataque está especializado en interceptar flotas hostiles.',
        'description_long' => 'El submarino de ataque se acerca sin ser visto y golpea con torpedos pesados. Es especialmente letal contra destructores, fragatas, corbetas y cargueros. Para dejar sitio a los torpedos y al reactor hubo que reducir la bodega, pero gasta relativamente poco Combustible. No tiene ninguna ventaja especial contra las defensas costeras.',
    ],
    'bomber' => [
        'title' => 'Crucero lanzamisiles',
        'description' => 'El crucero lanzamisiles se desarrolló especialmente para destruir las defensas de una base.',
        'description_long' => "A medida que las defensas costeras se reforzaban, las flotas necesitaban un barco capaz de romperlas. El crucero lanzamisiles lleva misiles guiados para ataques de precisión contra objetivos en tierra y puede destruir varias defensas en una sola ronda de combate.\n\nAl principio es lento. En cuanto la Propulsión nuclear llega al nivel 8, la incorpora y navega más rápido.",
    ],
    'destroyer' => [
        'title' => 'Porta­helicópteros',
        'description' => 'El portahelicópteros da caza a los submarinos de ataque y es uno de los buques de guerra más potentes.',
        'description_long' => "El portahelicópteros se desarrolló para contrarrestar a los submarinos de ataque. Sus helicópteros exploran amplias zonas con sonar y golpean antes de que un submarino pueda acercarse. Con su blindaje pesado y su enorme potencia de fuego, es uno de los barcos más temidos.\n\nSu tamaño lo hace lento, y construirlo y usarlo cuesta mucho Combustible.",
    ],
    'deathstar' => [
        'title' => 'Super­portaaviones',
        'description' => 'El poder destructivo del superportaaviones no tiene rival.',
        'description_long' => "El superportaaviones es el mayor buque de guerra jamás construido, una base flotante con miles de tripulantes. Se mueve tan despacio que todos lo ven venir, pero casi nadie puede detenerlo.\n\nArmado con Armas estratégicas, puede destruir flotas y defensas enteras, y es el único barco capaz de eliminar un puesto avanzado estratégico. Solo las potencias más avanzadas pueden construir un barco de este tamaño.",
    ],
    'reaper' => [
        'title' => 'Crucero de mando',
        'description' => 'El crucero de mando es un potente buque de guerra especializado en incursiones agresivas y en recuperar restos.',
        'description_long' => 'El crucero de mando es el buque insignia de la clase Comodoro. Encabeza el ataque con armas pesadas y un blindaje grueso, y sus bodegas reforzadas le permiten recuperar parte de los restos justo después de una batalla.',
    ],
    'rocket_launcher' => [
        'title' => 'Trinchera de infantería',
        'description' => 'La trinchera de infantería es una defensa sencilla y barata.',
        'description_long' => "Infantería con lanzacohetes portátiles, atrincherada a lo largo de la costa. Las trincheras son baratas y no requieren investigación, por lo que van muy bien contra incursiones pequeñas. Más adelante, en gran número, atraen el fuego enemigo y dan tiempo a las defensas más potentes para hacer su trabajo.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'light_laser' => [
        'title' => 'Nido de ametralladoras',
        'description' => 'Las ametralladoras pesadas con puntería automática causan más daño que las armas de infantería.',
        'description_long' => "El nido de ametralladoras combina ametralladoras pesadas con un sencillo sistema de control de tiro que sigue al blanco. Tiene más potencia de fuego y algo más de protección que una trinchera de infantería, con el mismo casco.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'heavy_laser' => [
        'title' => 'Batería costera',
        'description' => 'La batería costera protege los accesos a la base con cañones de calibre medio.',
        'description_long' => "Cañones de calibre medio tras hormigón macizo, dirigidos por un centro de control de tiro común. La batería costera es mucho más robusta que un nido de ametralladoras y causa daños serios a los buques de guerra ligeros.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'gauss_cannon' => [
        'title' => 'Artillería pesada',
        'description' => 'La artillería pesada dispara proyectiles de gran calibre a grandes distancias.',
        'description_long' => "Cañones de gran calibre cuyos proyectiles atraviesan el blindaje de casi cualquier barco. La artillería pesada es cara, pero obliga incluso a los grandes buques a mantener la distancia.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'ion_cannon' => [
        'title' => 'Tanque atrincherado',
        'description' => 'El tanque atrincherado está bien protegido y aguanta mucho más fuego que otras defensas de su tamaño.',
        'description_long' => "Un carro de combate enterrado hasta la torreta y cubierto por sistemas de protección activa. Su ataque es modesto, pero su gran escudo absorbe mucho fuego enemigo y protege a las defensas más potentes que tiene detrás.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'plasma_turret' => [
        'title' => 'Batería de misiles antibuque',
        'description' => 'La batería de misiles antibuque es la defensa más potente y supera en potencia de fuego incluso al portahelicópteros.',
        'description_long' => "Lanzadores móviles con misiles pesados que vuelan a ras del agua, conectados a estaciones de radar a lo largo de la costa. Un solo impacto puede dejar fuera de combate a un gran buque de guerra. Ninguna otra defensa tiene una potencia comparable, y pocas flotas atacan una base protegida por muchas de ellas.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'small_shield_dome' => [
        'title' => 'Búnker defensivo',
        'description' => 'El búnker defensivo cubre toda la base y absorbe una gran cantidad de fuego enemigo.',
        'description_long' => "Una red de refugios reforzados y señuelos que absorbe el fuego enemigo que de otro modo alcanzaría la base. Los ataques débiles no le hacen nada. Solo se puede construir un búnker defensivo por base.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'large_shield_dome' => [
        'title' => 'Complejo fortificado',
        'description' => 'El complejo fortificado es la evolución del búnker defensivo y aguanta ataques mucho más duros.',
        'description_long' => "Instalaciones a gran profundidad, hormigón grueso y sistemas de protección activa hacen al complejo fortificado mucho más resistente que un búnker defensivo. Solo se puede construir uno por base.\n\nDespués de una batalla, hay hasta un 70% de probabilidades de que las defensas destruidas vuelvan a funcionar.",
    ],
    'anti_ballistic_missile' => [
        'title' => 'Misiles interceptores',
        'description' => 'Los misiles interceptores destruyen los misiles balísticos que atacan la base.',
        'description_long' => 'Los misiles interceptores son la única protección contra los misiles balísticos. Cuando se detecta un lanzamiento, se disparan automáticamente y se guían hacia el misil que llega. Cada interceptor destruye un misil balístico y se consume al hacerlo.',
    ],
    'interplanetary_missile' => [
        'title' => 'Misiles balísticos',
        'description' => 'Los misiles balísticos destruyen las defensas enemigas.',
        'description_long' => 'Los misiles balísticos golpean las defensas de un objetivo desde muy lejos, sin arriesgar una flota. Las defensas que destruyen no se pueden reparar. Solo los misiles interceptores pueden detenerlos.',
    ],
    'kraken' => [
        'title' => 'Equipo de construcción',
        'description' => 'Reduce en <b>:duration</b> el tiempo de los edificios en construcción.',
    ],
    'detroid' => [
        'title' => 'Turno extra',
        'description' => 'Reduce en <b>:duration</b> el tiempo de los encargos actuales del Arsenal.',
    ],
    'newtron' => [
        'title' => 'Beca de investigación',
        'description' => 'Reduce en <b>:duration</b> el tiempo de las investigaciones en curso.',
    ],
    'metal_booster' => [
        'title' => 'Impulso de materiales',
        'description' => 'Aumenta la producción de Materiales de una base durante unos días.',
    ],
    'crystal_booster' => [
        'title' => 'Impulso de componentes',
        'description' => 'Aumenta la producción de Componentes de una base durante unos días.',
    ],
    'deuterium_booster' => [
        'title' => 'Impulso de combustible',
        'description' => 'Aumenta la producción de Combustible de una base durante unos días.',
    ],
    'armed_boat' => [
        'title' => 'Lancha armada',
        'description' => 'Una lancha rápida con una ametralladora en la proa y quien se atreva a subir. Una sola no es una amenaza, pero nunca vienen solas.',
    ],
    'trawler_mothership' => [
        'title' => 'Pesquero nodriza',
        'description' => 'Un pesquero oxidado con cañones soldados a la cubierta. Abastece a las lanchas de Marea Negra lejos de la costa y aguanta mucho castigo.',
    ],
    'rpg_nest' => [
        'title' => 'Nido de RPG',
        'description' => 'Varios lanzagranadas atados a una barandilla que disparan a la vez. Rara vez aciertan dos veces, pero hacen daño.',
    ],
    'heavy_machine_gun' => [
        'title' => 'Ametralladora pesada',
        'description' => 'Una ametralladora pesada sobre un soporte de chatarra y sacos de arena. Cubre la cubierta y las escaleras de la plataforma.',
    ],
    'improvised_launcher' => [
        'title' => 'Lanzacohetes casero',
        'description' => 'Tubos de perforación soldados a la base de una grúa que disparan cohetes hechos a mano. Nadie sabe dónde caerán, ni siquiera quienes los lanzan. Solo los tienen las plataformas más grandes.',
    ],
];
