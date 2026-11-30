<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Currency\CurrencyRateTable;
use Bitrix\Currency\CurrencyTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

/**
 * Компонент вывода актуального курса выбранной валюты.
 */
class OtusCurrencyRateComponent extends CBitrixComponent
{
    /**
     * Подготавливает и нормализует параметры компонента.
     *
     * @param array<string, mixed> $arParams Входные параметры.
     *
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CURRENCY'] = strtoupper(trim((string)($arParams['CURRENCY'] ?? '')));

        return $arParams;
    }

    /**
     * Точка входа компонента.
     *
     * @return void
     */
    public function executeComponent(): void
    {
        try {
            if (!Loader::includeModule('currency')) {
                throw new SystemException(Loc::getMessage('OTUS_CURRENCY_RATE_MODULE_REQUIRED'));
            }

            $currencyCode = (string)$this->arParams['CURRENCY'];
            if ($currencyCode === '') {
                throw new SystemException(Loc::getMessage('OTUS_CURRENCY_RATE_CURRENCY_EMPTY'));
            }

            $this->arResult = array_merge(
                $this->arResult,
                $this->buildResult($currencyCode)
            );

            $this->includeComponentTemplate();
        } catch (SystemException $exception) {
            ShowError($exception->getMessage());
        }
    }

    /**
     * Собирает данные для шаблона: валюта и актуальный курс.
     *
     * @param string $currencyCode Код валюты (ISO).
     *
     * @return array<string, mixed>
     *
     * @throws SystemException
     */
    protected function buildResult(string $currencyCode): array
    {
        $currency = CurrencyTable::getList([
            'select' => [
                'CURRENCY',
                'AMOUNT',
                'AMOUNT_CNT',
                'FULL_NAME' => 'CURRENT_LANG_FORMAT.FULL_NAME',
            ],
            'filter' => ['=CURRENCY' => $currencyCode],
            'limit' => 1,
        ])->fetch();

        if ($currency === false) {
            throw new SystemException(
                Loc::getMessage('OTUS_CURRENCY_RATE_CURRENCY_NOT_FOUND', ['#CODE#' => $currencyCode])
            );
        }

        $rateData = $this->getLatestRate($currencyCode, $currency);

        $baseCurrency = (string)\CCurrency::GetBaseCurrency();
        $rateFormatted = $this->formatRateValue(
            (float)$rateData['RATE'],
            (int)$rateData['RATE_CNT'],
            $currencyCode,
            $baseCurrency,
        );

        $dateRateFormatted = '';
        if ($rateData['DATE_RATE'] instanceof Date) {
            $dateRateFormatted = $rateData['DATE_RATE']->format('d.m.Y');
        }

        $currencyName = trim((string)($currency['FULL_NAME'] ?? ''));
        if ($currencyName === '') {
            $currencyName = (string)$currency['CURRENCY'];
        }

        return [
            'CURRENCY' => (string)$currency['CURRENCY'],
            'CURRENCY_NAME' => $currencyName,
            'RATE' => (float)$rateData['RATE'],
            'RATE_CNT' => (int)$rateData['RATE_CNT'],
            'DATE_RATE' => $rateData['DATE_RATE'],
            'DATE_RATE_FORMATTED' => $dateRateFormatted,
            'BASE_CURRENCY' => $baseCurrency,
            'RATE_FORMATTED' => $rateFormatted,
        ];
    }

    /**
     * Возвращает последний курс валюты из таблицы курсов или полей справочника.
     *
     * @param string $currencyCode Код валюты.
     * @param array<string, mixed> $currency Строка справочника валют.
     *
     * @return array{RATE: float|string, RATE_CNT: int|string, DATE_RATE: Date|null}
     */
    protected function getLatestRate(string $currencyCode, array $currency): array
    {
        $rateRow = CurrencyRateTable::getList([
            'select' => ['RATE', 'RATE_CNT', 'DATE_RATE'],
            'filter' => ['=CURRENCY' => $currencyCode],
            'order' => ['DATE_RATE' => 'DESC'],
            'limit' => 1,
        ])->fetch();

        if ($rateRow !== false) {
            return [
                'RATE' => $rateRow['RATE'],
                'RATE_CNT' => $rateRow['RATE_CNT'],
                'DATE_RATE' => $rateRow['DATE_RATE'] instanceof Date ? $rateRow['DATE_RATE'] : null,
            ];
        }

        return [
            'RATE' => $currency['AMOUNT'] ?? 0,
            'RATE_CNT' => $currency['AMOUNT_CNT'] ?? 1,
            'DATE_RATE' => null,
        ];
    }

    /**
     * Формирует строку курса для отображения в шаблоне.
     *
     * @param float $rate Значение курса.
     * @param int $rateCnt Номинал (количество единиц валюты).
     * @param string $currencyCode Код валюты.
     * @param string $baseCurrency Код базовой валюты.
     *
     * @return string
     */
    protected function formatRateValue(
        float $rate,
        int $rateCnt,
        string $currencyCode,
        string $baseCurrency,
    ): string {
        if ($rateCnt <= 0) {
            $rateCnt = 1;
        }

        return Loc::getMessage('OTUS_CURRENCY_RATE_VALUE', [
            '#CNT#' => (string)$rateCnt,
            '#CURRENCY#' => $currencyCode,
            '#RATE#' => number_format($rate, 4, '.', ' '),
            '#BASE#' => $baseCurrency,
        ]);
    }
}