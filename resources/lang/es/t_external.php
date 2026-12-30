<?php

/*
 * Spanish texts. What is missing here is shown in English.
 */
return [
    'login' => [
        'page_title' => config('app.name').' - Estrategia naval moderna',
        'btn' => 'Entrar',
        'email_label' => 'Correo electrónico',
        'password_label' => 'Contraseña',
        'submit' => 'Entrar',
    ],
    'register' => [
        'btn' => 'Crear cuenta',
        'email_label' => 'Correo electrónico',
        'password_label' => 'Contraseña',
        'password_hint' => 'Al menos 8 caracteres.',
        'terms_html' => 'Al crear una cuenta aceptas las <a data-dialog href=":terms">condiciones de uso</a> y la <a data-dialog href=":privacy">política de privacidad</a>.',
        'submit' => 'Crear cuenta',
    ],
    'home' => [
        'title' => 'Estrategia naval moderna en tu navegador',
        'description' => 'Construye tus bases, desarrolla tu tecnología y envía tu flota contra otros jugadores por el control del mar.',
        'meta_description' => 'Juego de estrategia de guerra naval moderna para navegador: construye bases, desarrolla tecnología y dirige tu flota.',
        'bases_title' => 'Construye tus bases',
        'bases_text' => 'Produce materiales, componentes y combustible, y levanta defensas costeras para protegerlos.',
        'arsenal_title' => 'Arma tu flota',
        'arsenal_text' => 'De lanchas patrulleras a un superportaaviones: cada barco tiene su función y su precio.',
        'fleet_title' => 'Envía tu flota',
        'fleet_text' => 'Explora, transporta, recupera y ataca por todos los continentes.',
        'close' => 'Cerrar',
        'load_error' => 'No se ha podido cargar esta página. Inténtalo otra vez.',
    ],
    'footer' => [
        'legal' => 'Aviso legal',
        'privacy_policy' => 'Política de privacidad',
        'terms' => 'Condiciones',
        'contact' => 'Contacto',
        'rules' => 'Reglas',
        'copyright' => '© '.config('app.name').'. Todos los derechos reservados.',
    ],
];
