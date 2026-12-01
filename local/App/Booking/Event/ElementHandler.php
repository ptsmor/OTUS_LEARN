<?php

namespace App\Booking\Event;

use CIBlockElement;
use CIBlockProperty;

/**
 * Синхронизирует служебное значение кастомного свойства с ID врача.
 */
class ElementHandler
{
    private static bool $syncInProgress = false;

    /**
     * После добавления элемента сохраняет ID в свойстве типа OtusProcedureBooking.
     *
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public static function onAfterElementAdd(array &$arFields): void
    {
        self::syncPropertyValue((int)($arFields['ID'] ?? 0), (int)($arFields['IBLOCK_ID'] ?? 0));
    }

    /**
     * После изменения элемента обновляет служебное значение свойства.
     *
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public static function onAfterElementUpdate(array &$arFields): void
    {
        self::syncPropertyValue((int)($arFields['ID'] ?? 0), (int)($arFields['IBLOCK_ID'] ?? 0));
    }

    /**
     * Записывает ID элемента в каждое свойство записи на процедуры.
     *
     * @param int $elementId ID элемента
     * @param int $iblockId ID инфоблока
     *
     * @return void
     */
    private static function syncPropertyValue(int $elementId, int $iblockId): void
    {
        if ($elementId <= 0 || $iblockId <= 0 || self::$syncInProgress) {
            return;
        }

        $propertyCodes = self::getBookingPropertyCodes($iblockId);
        if ($propertyCodes === []) {
            return;
        }

        $values = [];
        foreach ($propertyCodes as $code) {
            $values[$code] = (string)$elementId;
        }

        self::$syncInProgress = true;
        CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, $values);
        self::$syncInProgress = false;
    }

    /**
     * Возвращает коды свойств типа OtusProcedureBooking у инфоблока.
     *
     * @param int $iblockId ID инфоблока
     *
     * @return array<int, string>
     */
    private static function getBookingPropertyCodes(int $iblockId): array
    {
        $codes = [];
        $res = CIBlockProperty::GetList(
            ['SORT' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'USER_TYPE' => 'OtusProcedureBooking',
                'ACTIVE' => 'Y',
            ]
        );

        while ($row = $res->Fetch()) {
            if (!empty($row['CODE'])) {
                $codes[] = (string)$row['CODE'];
            }
        }

        return $codes;
    }
}