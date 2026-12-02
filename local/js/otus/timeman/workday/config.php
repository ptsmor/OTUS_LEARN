<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

return [
    'js' => './workday_confirm.js',
    'css' => './workday_confirm.css',
    'lang' => './lang/' . LANGUAGE_ID . '/workday_confirm.php',
    'rel' => [
        'main.core',
        'main.popup',
        'ui.buttons',
        'popup',
    ],
];