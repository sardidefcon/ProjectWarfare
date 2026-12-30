<?php

/*
 * Spanish texts. What is missing here is shown in English.
 */
return [
    'scrap_message_1' => 'Vale, gracias, adiós, ¡el siguiente!',
    'scrap_message_2' => '¡Hacer negocios contigo va a ser mi ruina!',
    'scrap_message_3' => 'Serían unos puntos más si no fuera por los agujeros de bala.',
    'error' => [
        'scrap' => [
            'not_enough_item' => 'No hay suficientes unidades disponibles: :item.',
            'storage_insufficient' => 'No había bastante sitio en el almacén, así que la cantidad de :item se ha reducido a :amount',
            'no_storage_space' => 'No hay sitio en el almacén para desguazar.',
            'no_items_selected' => 'No has elegido nada.',
            'offer_at_maximum' => 'La oferta ya está al máximo (75%).',
            'insufficient_dark_matter' => 'Influencia insuficiente.',
        ],
        'trade' => [
            'no_active_merchant' => 'No hay ningún mercader. Llama primero a uno.',
            'merchant_type_mismatch' => 'Trato no válido: este mercader no compra ese recurso.',
            'insufficient_dark_matter' => 'Influencia insuficiente. Necesitas :cost de Influencia para llamar a un mercader.',
            'invalid_resource_type' => 'Tipo de recurso no válido.',
            'not_enough_resource' => 'No hay suficiente :resource. Tienes :have y necesitas :need.',
            'storage_full' => 'El almacén de :resource está lleno. No se puede cerrar el trato.',
            'execution_failed' => 'No se ha podido cerrar el trato: :error',
        ],
    ],
    'success' => [
        'merchant_dismissed' => 'Mercader despedido.',
        'merchant_called' => 'Mercader llamado.',
        'trade_completed' => 'Trato cerrado.',
    ],
];
