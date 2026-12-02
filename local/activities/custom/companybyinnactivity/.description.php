<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

$arActivityDescription = [
    'NAME' => Loc::getMessage('COMPANYBYINN_DESCR_NAME'),
    'DESCRIPTION' => Loc::getMessage('COMPANYBYINN_DESCR_DESCR'),
    'TYPE' => 'activity',
    'CLASS' => 'CompanyByInnActivity',
    'JSCLASS' => 'BizProcActivity',
    'CATEGORY' => [
        'ID' => 'crm',
        'OWN_ID' => 'prowork_integrations',
        'OWN_NAME' => Loc::getMessage('COMPANYBYINN_DESCR_CATEGORY'),
    ],
    'RETURN' => [
        'CompanyId' => [
            'NAME' => Loc::getMessage('COMPANYBYINN_DESCR_FIELD_COMPANY_ID'),
            'TYPE' => 'int',
        ],
        'CompanyTitle' => [
            'NAME' => Loc::getMessage('COMPANYBYINN_DESCR_FIELD_COMPANY_TITLE'),
            'TYPE' => 'string',
        ],
        'Created' => [
            'NAME' => Loc::getMessage('COMPANYBYINN_DESCR_FIELD_CREATED'),
            'TYPE' => 'bool',
        ],
    ],
];