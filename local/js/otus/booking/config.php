<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

return [
    'js' => './procedure_booking.js',
    'lang' => './lang/' . LANGUAGE_ID . '/procedure_booking.php',
    'rel' => [
        'main.core',
        'main.popup',
        'ui.buttons',
        'ajax',
        'date',
    ],
];