<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    'NAME' => GetMessage('OTUS_CURRENCY_RATE_NAME'),
    'DESCRIPTION' => GetMessage('OTUS_CURRENCY_RATE_DESCRIPTION'),
    'ICON' => '/images/currency.gif',
    'SORT' => 10,
    'CACHE_PATH' => 'Y',
    'PATH' => [
        'ID' => 'otus',
        'NAME' => GetMessage('OTUS_CURRENCY_RATE_PATH_OTUS'),
        'CHILD' => [
            'ID' => 'currency',
            'NAME' => GetMessage('OTUS_CURRENCY_RATE_PATH_CURRENCY'),
            'SORT' => 10,
        ],
    ],
];