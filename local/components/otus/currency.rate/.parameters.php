<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Currency\CurrencyTable;
use Bitrix\Main\Loader;

/** @var array $arCurrentValues */

if (!Loader::includeModule('currency')) {
    return;
}

$arCurrencyList = [];
$currencyResult = CurrencyTable::getList([
    'select' => [
        'CURRENCY',
        'FULL_NAME' => 'CURRENT_LANG_FORMAT.FULL_NAME',
    ],
    'order' => ['SORT' => 'ASC', 'CURRENCY' => 'ASC'],
]);

while ($currency = $currencyResult->fetch()) {
    $name = (string)$currency['FULL_NAME'];
    if ($name === '') {
        $name = (string)$currency['CURRENCY'];
    }

    $arCurrencyList[(string)$currency['CURRENCY']] = $name . ' [' . $currency['CURRENCY'] . ']';
}

$defaultCurrency = 'USD';
if (!isset($arCurrencyList[$defaultCurrency])) {
    $keys = array_keys($arCurrencyList);
    $defaultCurrency = $keys[0] ?? '';
}

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'CURRENCY' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('OTUS_CURRENCY_RATE_PARAM_CURRENCY'),
            'TYPE' => 'LIST',
            'VALUES' => $arCurrencyList,
            'DEFAULT' => $defaultCurrency,
        ],
    ],
];