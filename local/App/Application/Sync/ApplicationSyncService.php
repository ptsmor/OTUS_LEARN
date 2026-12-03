<?php

namespace App\Application\Sync;

use App\Application\ApplicationIblockService;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;
use CCrmDeal;
use CIBlockElement;
use CIBlockProperty;

/**
 * Двусторонняя синхронизация полей заявки и связанной сделки CRM.
 */
class ApplicationSyncService
{
    private static bool $pushingToDeal = false;

    private static bool $pushingToApplication = false;

    private ApplicationIblockService $iblockService;

    /** @var array<int, array<string, int>> */
    private array $propertyIdCache = [];

    /**
     * @param ApplicationIblockService|null $iblockService Сервис списка заявок
     */
    public function __construct(?ApplicationIblockService $iblockService = null)
    {
        $this->iblockService = $iblockService ?? new ApplicationIblockService();
    }

    /**
     * После создания заявки: сумма и ответственный → сделка.
     *
     * @param int $elementId ID элемента заявки
     *
     * @return void
     */
    public function pushElementToDeal(int $elementId): void
    {
        if ($elementId <= 0 || self::$pushingToApplication || self::$pushingToDeal) {
            return;
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule('iblock')) {
            return;
        }

        Loc::loadMessages(__FILE__);

        $iblockId = $this->iblockService->getIblockId();
        if ($iblockId <= 0) {
            return;
        }

        $snapshot = $this->loadElementSnapshot($elementId, $iblockId);
        if ($snapshot === null) {
            return;
        }

        $dealId = $this->parseDealId($snapshot['DEAL']);
        if ($dealId <= 0) {
            return;
        }

        $this->updateDealFromApplication($dealId, $snapshot['SUM'], $snapshot['ASSIGNED']);
    }

    /**
     * Перед сохранением заявки: изменения SUM / ASSIGNED из формы → сделка.
     *
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public function pushElementToDealOnBeforeUpdate(array &$arFields): void
    {
        if (self::$pushingToApplication || self::$pushingToDeal) {
            return;
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule('iblock')) {
            return;
        }

        Loc::loadMessages(__FILE__);

        $elementId = (int) ($arFields['ID'] ?? 0);
        $iblockId = (int) ($arFields['IBLOCK_ID'] ?? 0);
        if ($elementId <= 0 || !$this->iblockService->isApplicationsIblock($iblockId)) {
            return;
        }

        $propIds = $this->getPropertyIds($iblockId);
        if ($propIds === []) {
            return;
        }

        $dealId = $this->resolveDealIdForElement($iblockId, $elementId, $arFields, $propIds);
        if ($dealId <= 0) {
            return;
        }

        $propertyValues = $arFields['PROPERTY_VALUES'] ?? [];
        if (!is_array($propertyValues)) {
            return;
        }

        $sum = null;
        $assigned = null;

        if (array_key_exists($propIds[ApplicationIblockService::PROP_SUM], $propertyValues)) {
            $raw = $this->extractFromPropertyValues(
                $propIds[ApplicationIblockService::PROP_SUM],
                $arFields
            );
            $sum = $this->parseMoneyValue($raw);
        }

        if (array_key_exists($propIds[ApplicationIblockService::PROP_ASSIGNED], $propertyValues)) {
            $raw = $this->extractFromPropertyValues(
                $propIds[ApplicationIblockService::PROP_ASSIGNED],
                $arFields
            );
            $assigned = (int) $raw;
        }

        if ($sum === null && $assigned <= 0) {
            return;
        }

        $this->updateDealFromApplication($dealId, $sum, $assigned > 0 ? $assigned : null);
    }

    /**
     * Перед сохранением сделки: изменения OPPORTUNITY / ASSIGNED_BY_ID → заявки.
     *
     * @param array<string, mixed> $arFields Поля сделки
     *
     * @return void
     */
    public function pushDealToElementsOnBeforeUpdate(array &$arFields): void
    {
        if (self::$pushingToDeal || self::$pushingToApplication) {
            return;
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule('iblock')) {
            return;
        }

        Loc::loadMessages(__FILE__);

        $dealId = (int) ($arFields['ID'] ?? 0);
        if ($dealId <= 0) {
            return;
        }

        $iblockId = $this->iblockService->getIblockId();
        if ($iblockId <= 0) {
            return;
        }

        $targetSum = null;
        $targetAssigned = null;

        if (array_key_exists('OPPORTUNITY', $arFields)) {
            $targetSum = round((float) $arFields['OPPORTUNITY'], 2);
        }

        if (array_key_exists('ASSIGNED_BY_ID', $arFields)) {
            $targetAssigned = (int) $arFields['ASSIGNED_BY_ID'];
        }

        if ($targetSum === null && $targetAssigned === null) {
            return;
        }

        $elementIds = $this->findElementIdsByDeal($iblockId, $dealId);
        if ($elementIds === []) {
            return;
        }

        $currency = Loc::getMessage('OTUS_APP_SYNC_CURRENCY_DEFAULT') ?: 'RUB';

        foreach ($elementIds as $elementId) {
            $values = [];

            if ($targetSum !== null) {
                $values[ApplicationIblockService::PROP_SUM] = [
                    'VALUE' => (string) $targetSum,
                    'DESCRIPTION' => $currency,
                ];
            }

            if ($targetAssigned !== null && $targetAssigned > 0) {
                $values[ApplicationIblockService::PROP_ASSIGNED] = $targetAssigned;
            }

            if ($values === []) {
                continue;
            }

            self::$pushingToApplication = true;
            CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, $values);
            self::$pushingToApplication = false;
        }
    }

    /**
     * @return bool
     */
    public static function isPushingToDeal(): bool
    {
        return self::$pushingToDeal;
    }

    /**
     * @return bool
     */
    public static function isPushingToApplication(): bool
    {
        return self::$pushingToApplication;
    }

    /**
     * @param int                  $dealId   ID сделки
     * @param float|null           $sum      Сумма
     * @param int|null             $assigned ID ответственного
     *
     * @return void
     */
    private function updateDealFromApplication(int $dealId, ?float $sum, ?int $assigned): void
    {
        $dealRow = CCrmDeal::GetByID($dealId, false);
        if (!is_array($dealRow)) {
            return;
        }

        $update = [];

        if ($sum !== null) {
            $currentOpportunity = round((float) ($dealRow['OPPORTUNITY'] ?? 0), 2);
            if (abs($currentOpportunity - $sum) >= 0.01) {
                $update['OPPORTUNITY'] = $sum;
            }
        }

        if ($assigned !== null && $assigned > 0) {
            $currentAssigned = (int) ($dealRow['ASSIGNED_BY_ID'] ?? 0);
            if ($currentAssigned !== $assigned) {
                $update['ASSIGNED_BY_ID'] = $assigned;
            }
        }

        if ($update === []) {
            return;
        }

        self::$pushingToDeal = true;
        $deal = new CCrmDeal(false);
        $deal->Update($dealId, $update, true, true, ['DISABLE_USER_FIELD_CHECK' => true]);
        self::$pushingToDeal = false;
    }

    /**
     * @param int                  $iblockId  ID инфоблока
     * @param int                  $elementId ID элемента
     * @param array<string, mixed> $arFields  Поля формы
     * @param array<string, int>   $propIds   CODE → ID свойств
     *
     * @return int
     */
    private function resolveDealIdForElement(
        int $iblockId,
        int $elementId,
        array $arFields,
        array $propIds
    ): int {
        $dealPropId = $propIds[ApplicationIblockService::PROP_DEAL] ?? 0;
        if ($dealPropId > 0 && isset($arFields['PROPERTY_VALUES'][$dealPropId])) {
            $fromForm = $this->parseDealId(
                $this->extractFromPropertyValues($dealPropId, $arFields)
            );
            if ($fromForm > 0) {
                return $fromForm;
            }
        }

        $snapshot = $this->loadElementSnapshot($elementId, $iblockId);
        if ($snapshot === null) {
            return 0;
        }

        return $this->parseDealId($snapshot['DEAL']);
    }

    /**
     * @param int $iblockId ID инфоблока
     * @param int $dealId   ID сделки
     *
     * @return array<int, int>
     */
    private function findElementIdsByDeal(int $iblockId, int $dealId): array
    {
        $ids = [];

        foreach ([$dealId, 'D_' . $dealId] as $token) {
            $res = CIBlockElement::GetList(
                ['ID' => 'ASC'],
                [
                    'IBLOCK_ID' => $iblockId,
                    'PROPERTY_' . ApplicationIblockService::PROP_DEAL => $token,
                ],
                false,
                false,
                ['ID']
            );

            while ($row = $res->Fetch()) {
                $id = (int) ($row['ID'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        if ($ids !== []) {
            return array_values($ids);
        }

        $res = CIBlockElement::GetList(
            ['ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId],
            false,
            false,
            ['ID', 'IBLOCK_ID']
        );

        while ($ob = $res->GetNextElement()) {
            $fields = $ob->GetFields();
            $props = $ob->GetProperties();
            $dealRaw = $props[ApplicationIblockService::PROP_DEAL]['VALUE'] ?? null;
            if ($this->parseDealId($dealRaw) === $dealId) {
                $id = (int) ($fields['ID'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * @param int $iblockId ID инфоблока
     *
     * @return array<string, int>
     */
    private function getPropertyIds(int $iblockId): array
    {
        if (isset($this->propertyIdCache[$iblockId])) {
            return $this->propertyIdCache[$iblockId];
        }

        $map = [];
        $codes = [
            ApplicationIblockService::PROP_DEAL,
            ApplicationIblockService::PROP_SUM,
            ApplicationIblockService::PROP_ASSIGNED,
        ];

        foreach ($codes as $code) {
            $res = CIBlockProperty::GetList(
                ['SORT' => 'ASC'],
                ['IBLOCK_ID' => $iblockId, 'CODE' => $code]
            );
            if ($row = $res->Fetch()) {
                $rowCode = (string) ($row['CODE'] ?? '');
                if ($rowCode !== '') {
                    $map[$rowCode] = (int) $row['ID'];
                }
            }
        }

        $this->propertyIdCache[$iblockId] = $map;

        return $map;
    }

    /**
     * @param int                  $propId   ID свойства
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return mixed
     */
    private function extractFromPropertyValues(int $propId, array $arFields): mixed
    {
        $propertyValues = $arFields['PROPERTY_VALUES'] ?? [];
        if (!is_array($propertyValues) || !array_key_exists($propId, $propertyValues)) {
            return null;
        }

        $val = $propertyValues[$propId];

        if (is_array($val)) {
            $first = reset($val);
            if (is_array($first) && array_key_exists('VALUE', $first)) {
                return $first['VALUE'];
            }

            if (is_array($first)) {
                return reset($first);
            }

            return $first;
        }

        return $val;
    }

    /**
     * @param int $elementId ID элемента
     * @param int $iblockId  ID инфоблока
     *
     * @return array{DEAL: mixed, SUM: float|null, ASSIGNED: int}|null
     */
    private function loadElementSnapshot(int $elementId, int $iblockId): ?array
    {
        $props = [];
        CIBlockElement::GetPropertyValuesArray(
            $props,
            $iblockId,
            ['ID' => $elementId],
            [
                'CODE' => [
                    ApplicationIblockService::PROP_DEAL,
                    ApplicationIblockService::PROP_SUM,
                    ApplicationIblockService::PROP_ASSIGNED,
                ],
            ]
        );

        if (!isset($props[$elementId])) {
            return null;
        }

        $raw = $props[$elementId];

        return [
            'DEAL' => $this->extractPropertyValue($raw[ApplicationIblockService::PROP_DEAL] ?? null),
            'SUM' => $this->parseMoneyValue($this->extractPropertyValue($raw[ApplicationIblockService::PROP_SUM] ?? null)),
            'ASSIGNED' => (int) $this->extractPropertyValue($raw[ApplicationIblockService::PROP_ASSIGNED] ?? null),
        ];
    }

    /**
     * @param mixed $propertyRow Значение из GetPropertyValuesArray
     *
     * @return mixed
     */
    private function extractPropertyValue(mixed $propertyRow): mixed
    {
        if (!is_array($propertyRow)) {
            return $propertyRow;
        }

        if (array_key_exists('VALUE', $propertyRow)) {
            return $propertyRow['VALUE'];
        }

        return null;
    }

    /**
     * @param mixed $raw Значение свойства CRM
     *
     * @return int
     */
    private function parseDealId(mixed $raw): int
    {
        if (is_array($raw)) {
            $raw = reset($raw);
        }

        if ($raw === null || $raw === '') {
            return 0;
        }

        $string = (string) $raw;
        if (preg_match('/^D_(\d+)$/i', $string, $matches)) {
            return (int) $matches[1];
        }

        if (ctype_digit($string)) {
            return (int) $string;
        }

        return 0;
    }

    /**
     * @param mixed $raw Значение Money-свойства
     *
     * @return float|null
     */
    private function parseMoneyValue(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_array($raw)) {
            if (isset($raw['VALUE'])) {
                $raw = $raw['VALUE'];
            } else {
                $raw = reset($raw);
            }
        }

        $string = (string) $raw;
        if (str_contains($string, '|')) {
            $parts = explode('|', $string, 2);
            $string = $parts[0];
        }

        $string = str_replace([' ', ','], ['', '.'], $string);
        if ($string === '' || !is_numeric($string)) {
            return null;
        }

        return round((float) $string, 2);
    }
}