<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$arComponentDescription = [
    'NAME' => Loc::getMessage('OTUS_CRMNOTES_COMPONENT_NAME'),
    'DESCRIPTION' => Loc::getMessage('OTUS_CRMNOTES_COMPONENT_DESC'),
    'PATH' => [
        'ID' => 'otus',
        'NAME' => 'OTUS',
    ],
];