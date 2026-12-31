<?php

/*
 * The campaign of Captain Varga: what she says and what she asks for. Its rewards are in config/story.php.
 * Everything under "ui" is sent to the browser.
 */
return [
    // The first time that a player comes in. They answer whether they want her explanations.
    'welcome' => [
        'lines' => [
            'Aquí Varga. ¿Me recibes, comandante?',
            'Soy la capitana Elena Varga. Stratcom te ha dado una costa vacía y a mí me ha pedido que evite que la pierdas.',
            'Antes de empezar, dime una cosa: ¿has mandado alguna vez una base?',
        ],
        'beginner' => 'Bien. Nadie nace sabiendo, y quien dice lo contrario suele durar poco. No voy a llevarte de la mano: yo te doy misiones y tú decides cuándo hacerlas. Cada una tiene su recompensa, así que pasa a recogerla.',
        'veteran' => 'Entonces no te haré perder el tiempo. Te dejo las misiones en el diario, que los primeros recursos salen de ahí. Si me echas de menos, sigo en la radio.',
    ],
    'farewell' => [
        'Hemos terminado. Aquí tienes 3.000 de Influencia y una semana con el Jefe de Estado Mayor, que pone en cola tus obras para que duermas. No empieza a contar hasta que pulses Activar, así que guárdala para cuando te haga falta.',
        'Una última cosa. Aquella noche perdí doce barcos, pero en el fondo del puerto solo encontramos once. El otro navega con bandera negra. Si algún día lo ves, comandante, avísame antes de disparar.',
    ],

    'chapters' => [
        1 => [
            'name' => 'Puesta en marcha',
            'opening' => 'Una base sin electricidad es un aparcamiento con vistas al mar. Empezaremos por ahí.',
            'closing' => 'Ya tienes luz, y los recursos llegan solos incluso mientras duermes. Aprovecha, que será lo último que ocurra solo.',
        ],
        2 => [
            'name' => 'La base crece',
            'opening' => 'Ahora mismo tardas demasiado en todo. Vamos a arreglarlo.',
            'closing' => 'Esto empieza a parecer una base. Por desgracia, también lo parece desde fuera.',
        ],
        3 => [
            'name' => 'A la mar',
            'opening' => 'Tienes una costa, recursos y vecinos. Tarde o temprano, alguien sumará las tres cosas. Y sigue mejorando la Mina, la Planta electrónica y la Refinería aunque yo no te lo pida. Mis recompensas dan para empezar una flota, no para mantenerla.',
            'closing' => 'Ya tienes flota. Regla número uno: un barco en puerto es un blanco. Créeme en esto.',
        ],
        4 => [
            'name' => 'Ojos en el mapa',
            'opening' => 'Se puede atacar sin mirar antes. A quien lo hace, el resto lo llamamos «restos».',
            'closing' => 'Ya sabes mirar antes de disparar. Vas por delante de media costa.',
        ],
        5 => [
            'name' => 'Primera sangre',
            'opening' => 'Marea Negra son marineros sin sueldo y mercenarios sin guerra. Tomaron las plataformas que nadie quiso defender y ahora venden el combustible. No son monstruos. Pero tampoco van a devolverlo si se lo pides bien.',
            'closing' => 'Aquella noche tuve cuarenta minutos y doce barcos. Pensé que era mejor esperar al amanecer. Tú acabas de hacerlo mejor que yo.',
        ],
        6 => [
            'name' => 'Aguas desconocidas',
            'opening' => 'Más allá de la última costa no hay cartas fiables. Hay cosas flotando, y algunas todavía tienen dueño.',
            'closing' => 'Ya has ido más lejos que la mayoría. Y has vuelto, que es la parte que importa.',
        ],
        7 => [
            'name' => 'Segunda bandera',
            'opening' => 'Quien tiene una sola base tiene un solo sitio donde perderlo todo.',
            'closing' => 'Dos banderas. Ahora, si te atacan en un sitio, tienes otro desde el que enfadarte.',
        ],
        8 => [
            'name' => 'Alto mando',
            'opening' => 'Sabes producir, combatir y salir corriendo a tiempo. Solo falta decidir qué comandante quieres ser y con quién.',
            'closing' => '',
        ],
    ],

    'objectives' => [
        'solar' => [
            'name' => 'Sube el Parque solar a nivel 2',
            'text' => 'Todo lo que produce gasta electricidad, así que primero se genera y después se gasta. Está en Base, en Industria. Mucha gente lo hace al revés y luego me pregunta por qué no funciona nada.',
        ],
        'mine' => [
            'name' => 'Sube la Mina a nivel 2',
            'text' => 'De ella salen los Materiales, y sin Materiales no se construye nada. Antes de cada mejora, mira cuánta electricidad pide y cuánta te queda.',
        ],
        'electronics' => [
            'name' => 'Construye la Planta electrónica',
            'text' => 'Fabrica Componentes, que hacen falta para investigar y para casi todos los barcos. Al principio parecen un lujo. Dentro de una semana no tendrás suficientes.',
        ],
        'refinery' => [
            'name' => 'Construye la Refinería',
            'text' => 'El Combustible mueve tu flota, y es lo más valioso que hay en estas aguas. La Refinería gasta el doble de electricidad que una Mina, así que sube antes el Parque solar a nivel 3.',
        ],
        'production' => [
            'name' => 'Revisa tu producción con la electricidad en positivo',
            'text' => 'Abre Producción y compara lo que generas con lo que consumes. Si falta electricidad, no se apaga un edificio: bajan el ritmo todos a la vez. Es la avería más tonta del oficio, y la más frecuente.',
        ],
        'factory' => [
            'name' => 'Construye la Fábrica',
            'text' => 'Acorta todas las obras de esta base, y el primer nivel ya las deja en la mitad. Cuanto antes la tengas, más tiempo te ahorra. Con el nivel 2 podrás abrir el Arsenal.',
        ],
        'laboratory' => [
            'name' => 'Construye el Laboratorio',
            'text' => 'Sin él no hay investigación, y sin investigación tu flota sería una barca con bandera. Ten en cuenta que no puede investigar mientras lo amplías.',
        ],
        'research' => [
            'name' => 'Empieza una investigación',
            'text' => 'Te sugiero Ingeniería energética, porque abre la puerta a los motores. Lo que investigas sirve en todas tus bases, y solo puede haber una investigación en marcha. Elige con calma, pero elige: un Laboratorio parado también cuesta dinero.',
        ],
        'storage' => [
            'name' => 'Amplía un almacén',
            'text' => 'Cada recurso tiene su límite, y cuando el almacén se llena, la producción se detiene. Empieza por el Depósito de materiales, que suele llenarse primero. Mira siempre cuánto falta para el lleno antes de irte a dormir.',
        ],
        'arsenal' => [
            'name' => 'Construye el Arsenal',
            'text' => 'De ahí salen los barcos y también las defensas. Necesita la Fábrica a nivel 2. Mientras lo amplías no construye nada, así que no lo mejores con prisa por un encargo.',
        ],
        'defense' => [
            'name' => 'Construye tu primera defensa',
            'text' => 'La Trinchera de infantería es barata y solo pide un Arsenal. Las defensas no se mueven, pero después de un combate suelen recuperarse siete de cada diez. No ganarán una guerra. Harán que tu vecino busque una costa más fácil.',
        ],
        'patrol' => [
            'name' => 'Construye una Lancha patrullera',
            'text' => 'Investiga Motores convencionales y encárgala en el Arsenal. Es pequeña, barata y ruidosa, y en grupo da más problemas de lo que parece. Yo empecé con una. Hacía agua.',
        ],
        'supply' => [
            'name' => 'Construye un Buque de suministros',
            'text' => 'Una lancha apenas lleva 50 unidades de carga, y este barco lleva 5.000. Sirve para repartir recursos entre tus bases y para traer el botín a casa. También sirve para sacar tus recursos de la base cuando alguien viene a por ellos, pero de eso hablaremos.',
        ],
        'drone' => [
            'name' => 'Construye un Dron de reconocimiento',
            'text' => 'Pide Arsenal, Motores convencionales e Inteligencia. Es barato, rapidísimo y no lleva a nadie a bordo. Fabrica unos cuantos, porque alguno no volverá.',
        ],
        'map' => [
            'name' => 'Abre el mapa de tu región',
            'text' => 'Verás quién vive cerca, qué ubicaciones están libres y dónde quedan restos. Los más próximos serán tus aliados o tus problemas. Conviene saber cuáles son cuáles antes de que lo decidan ellos.',
        ],
        'scout' => [
            'name' => 'Espía una base o una plataforma',
            'text' => 'Elige un objetivo en el mapa y envía drones. Si es la base de otro comandante, sabrá que has estado allí. Si es una plataforma de Marea Negra, nadie se quejará: hay una pequeña cerca que solo ves tú, y te vendrá bien para lo que sigue.',
        ],
        'report' => [
            'name' => 'Lee el informe',
            'text' => 'Está en Informes, en Reconocimiento. Te dice qué recursos hay y, si has enviado drones suficientes, qué barcos y qué defensas los protegen. Si falta algo, no significa que no exista: significa que no lo has visto. Envía más drones o mejora Inteligencia.',
        ],
        'platform' => [
            'name' => 'Derrota a los piratas de la plataforma',
            'text' => 'Envía unas diez Lanchas patrulleras, y un Buque de suministros para traer el Combustible. Con menos también se puede ganar, pero no me gusta apostar con la tripulación de otros. Solo te llevas lo que quepa en tus bodegas.',
        ],
        'battle' => [
            'name' => 'Lee el informe de combate',
            'text' => 'Está en Informes, en Combate. Mira qué perdiste, qué perdieron ellos y en qué asalto se decidió. Quien solo lee la palabra «victoria» no aprende nada. Yo tenía un cajón lleno de victorias.',
        ],
        'salvage' => [
            'name' => 'Recoge los restos',
            'text' => 'Parte de lo que se hunde se puede aprovechar, y es de quien llegue primero, haya combatido o no. Hace falta un Buque de salvamento, que aún te queda lejos, así que te cedo uno de los míos. Trátalo bien. Es feo, pero ha pagado muchas facturas.',
        ],
        'recall' => [
            'name' => 'Ordena a una flota que dé la vuelta',
            'text' => 'Abre una flota en ruta y pulsa Ordenar regreso. Tardará en volver lo mismo que lleve navegado, y el combustible del viaje no se recupera. Puedes hacerlo hasta que llegue a su destino. Parece un detalle. Es lo que me habría salvado.',
        ],
        'drill' => [
            'name' => 'Simulacro: salva tu flota',
            'text' => 'Marea Negra quiere la revancha y voy a fingir que ya viene. Empieza cuando tú digas y, si sale mal, no pierdes nada.',
            'steps' => [
                'Carga en tus barcos todos los recursos que quepan.',
                'Envíalos a todos fuera antes de que llegue el ataque. Con el Buque de salvamento en el grupo, pueden ir a por los restos de la plataforma. Más adelante también te servirán una expedición u otra base tuya.',
                'Cuando el ataque haya pasado, ordena el regreso.',
            ],
            'after' => 'Quien ataque encontrará un puerto vacío y poco que robar. Puedes sacar los barcos sin carga, pero entonces los recursos se quedan expuestos. Todo tiene un precio: una flota en el mar no defiende la base, y tus defensas lucharán solas. Si crees que puedes ganar, quédate. Si no, márchate sin vergüenza.',
        ],
        'expeditions' => [
            'name' => 'Investiga Operaciones expedicionarias',
            'text' => 'Necesita el Laboratorio, Turbinas de gas e Inteligencia, así que ve preparándolo con tiempo. Te permite explorar mar abierto y también gobernar una segunda base. Es cara. Es de las que se pagan solas.',
        ],
        'expedition' => [
            'name' => 'Envía una expedición',
            'text' => 'El destino es el mar abierto, más allá de la última ubicación de una región. Puedes volver con recursos, barcos o Influencia, con las manos vacías o con piratas detrás. De vez en cuando no vuelve nadie, así que no envíes nada que no puedas perder. Mientras explora, tu flota tampoco está en puerto, pero ya no podrás hacerla volver antes de tiempo.',
        ],
        'market' => [
            'name' => 'Visita el Mercado',
            'text' => 'Hay subastas, importaciones y mercaderes que cambian lo que te sobra por lo que te falta. Llamar a un mercader cuesta Influencia, así que hazlo para cantidades grandes. Mirar es gratis. Regatear con un subastador, inútil.',
        ],
        'item' => [
            'name' => 'Usa el objeto que te regalo',
            'text' => 'Es un Equipo de construcción de bronce: quita 30 minutos a una obra. Ponla en marcha y úsalo desde la propia orden o desde la Tienda. Gástalo en una obra larga, porque el tiempo que sobre se pierde.',
        ],
        'assault' => [
            'name' => 'Construye un Buque de asalto anfibio',
            'text' => 'Pide el Arsenal a nivel 4 y Turbinas de gas a nivel 3. Es caro y hace un solo viaje: lo que lleva dentro se convierte en tu base nueva. Es el único barco que me alegra no volver a ver.',
        ],
        'climates' => [
            'name' => 'Compara los climas en el mapa',
            'text' => 'El templado no tiene pegas y deja más sitio para construir. El árido da más Combustible y mejor energía solar, a cambio de Componentes. El ártico da más Componentes, pero sus parques solares rinden poco y todo gasta más electricidad. El mejor es el que produce lo que a ti te falta.',
        ],
        'base' => [
            'name' => 'Funda tu segunda base',
            'text' => 'Elige una ubicación libre y envía el buque a Establecer base. Llena su bodega antes de salir, porque esa carga se queda en la base nueva. Cerca de casa os ayudaréis mejor. Lejos, tendrás otro clima y viajes más largos. Si más adelante quieres otra, mejora Operaciones expedicionarias.',
        ],
        'resources' => [
            'name' => 'Envíale recursos',
            'text' => 'Con Transporte, los barcos entregan la carga y vuelven. Con Despliegue se quedan allí, y ese es otro buen refugio cuando alguien venga a por tu flota. Una base nueva come mucho y no da las gracias.',
        ],
        'class' => [
            'name' => 'Elige tu clase',
            'text' => 'Industrial, para quien vive de producir y comerciar. Comodoro, para quien vive de su flota. Navegante, para quien prefiere investigar y explorar. La primera elección es gratis y cambiarla cuesta mucha Influencia, así que piénsalo. Tus flotas tienen que estar en casa para elegir.',
        ],
        'alliance' => [
            'name' => 'Únete a una alianza o funda una',
            'text' => 'Los aliados pueden defender tu base y atacar contigo. También sirven para algo más importante: que alguien te avise a las tres de la mañana. A mí no me avisó un aliado. Me avisó el ruido.',
        ],
        'comrade' => [
            'name' => 'Añade un camarada',
            'text' => 'Búscalo por su nombre y envíale una solicitud. No hace falta estar en la misma alianza para defenderse o atacar juntos. Elige a alguien que conteste.',
        ],
        'officers' => [
            'name' => 'Conoce a los cinco oficiales',
            'text' => 'Cada uno mejora una parte de tu mando durante un tiempo, a cambio de Influencia. No los necesitas para jugar bien. Pero hay uno que quiero que pruebes, y la primera semana la pago yo.',
        ],
    ],

    'claim' => [
        'not_available' => 'Esta recompensa ya no está pendiente.',
    ],

    'officer' => [
        'not_available' => 'Ya has activado esta semana.',
    ],

    'drill' => [
        'no_ships' => 'Necesitas algún barco en puerto para el simulacro.',
        'running' => 'El simulacro ya ha empezado.',
    ],

    'ui' => [
        'title' => 'Campaña de la capitana Varga',
        'guide' => 'Capitana Elena Varga',
        'tab_story' => 'Campaña',
        'tab_missions' => 'Misiones',
        'tab_pass' => 'Pase',
        'chapter' => 'Capítulo :number',
        'progress' => ':done de :total',
        'chapter_reward' => 'Recompensa del capítulo',
        'objective_reward' => 'Recompensa',
        'final_reward' => 'Recompensa de la campaña',
        'officer_week' => 'Jefe de Estado Mayor, una semana',
        'done' => 'Hecho.',
        'any_order' => 'En el orden que quieras.',
        'go' => 'Ir',
        'paused' => 'La campaña te espera mientras estás de vacaciones.',
        'finished' => 'Campaña terminada',
        'news' => 'Misión cumplida: :name',
        'news_chapter' => 'Capítulo terminado: :name',
        'officer_note' => 'La semana empieza cuando pulses Activar.',
        'officer_used' => 'Ya has usado la semana con el Jefe de Estado Mayor.',
        'officer_start' => 'Activar',
        'officer_question' => '¿Empezar la semana ahora?',
        'officer_until' => 'Trabajaría hasta',
        'officer_started' => 'El Jefe de Estado Mayor ya está trabajando',
        'officer_wait' => 'Todavía no',
        'drill' => 'Simulacro',
        'drill_start' => 'Empezar el simulacro',
        'drill_again' => 'Repetirlo',
        'drill_started' => 'Empieza el simulacro. El ataque llega en :minutes minutos',
        'drill_running' => 'El ataque llega en',
        'drill_send' => 'Sacar la flota',
        'drill_saved' => 'Simulacro superado: el puerto estaba vacío',
        'drill_caught' => 'El ataque ha encontrado tu flota en puerto',
        'drill_ships' => 'Barcos en puerto',
        'drill_exposed' => 'Recursos que se habrían llevado',
        'drill_no_loss' => 'No has perdido nada. Puedes repetirlo cuando quieras.',
        'drill_fake' => 'Este ataque es un simulacro. No se pierde nada.',
        'drill_recall' => 'El ataque ha pasado. Ya puedes ordenar el regreso de tu flota.',
        'answer_beginner' => 'Es mi primera base',
        'answer_beginner_use' => 'Varga te guía y te explica cada misión',
        'answer_veteran' => 'Ya tengo experiencia',
        'answer_veteran_use' => 'Mismas misiones y recompensas, sin explicaciones',
        'first_mission' => 'Ver mi primera misión',
        'to_base' => 'A la base',
        'skip' => 'Saltar',
        'continue' => 'Continuar',
        'claim' => 'Recoger',
        'claimed' => 'Recogida',
        'claim_note' => 'Tu recompensa te espera.',
        'collected' => 'Recompensa recogida',
        'log' => 'Misiones de Varga',
        'log_waiting' => 'Misiones de Varga, :count por recoger',
        'log_open' => 'Abrir el diario',
        'log_close' => 'Cerrar',
        'others' => 'Por recoger',
        'order' => 'Orden de misión',
        'fulfilled' => 'Cumplida',
        'route' => 'Ruta de la campaña',
        'guide_on' => 'Varga te guía',
        'guide_off' => 'Varga en silencio',
        'guide_ask_on' => 'Pedir que te guíe',
        'guide_ask_off' => 'Pedir silencio',
    ],
];
