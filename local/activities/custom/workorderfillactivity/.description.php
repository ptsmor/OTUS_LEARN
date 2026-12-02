<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

$arActivityDescription = [
    'NAME' => Loc::getMessage('WORKORDERFILL_DESCR_NAME'),
    'DESCRIPTION' => Loc::getMessage('WORKORDERFILL_DESCR_DESCR'),
    'TYPE' => 'activity',
    'CLASS' => 'WorkOrderFillActivity',
    'JSCLASS' => 'BizProcActivity',
    'CATEGORY' => [
        'ID' => 'crm',
        'OWN_ID' => 'prowork_crm',
        'OWN_NAME' => Loc::getMessage('WORKORDERFILL_DESCR_CATEGORY'),
    ],
    'RETURN' => [
        'DealId' => [
            'NAME' => Loc::getMessage('WORKORDERFILL_DESCR_FIELD_DEAL_ID'),
            'TYPE' => 'int',
        ],
        'ElementId' => [
            'NAME' => Loc::getMessage('WORKORDERFILL_DESCR_FIELD_ELEMENT_ID'),
            'TYPE' => 'int',
        ],
    ],
];