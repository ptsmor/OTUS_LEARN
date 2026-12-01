<?php

namespace App\UserTypes;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\Page\AssetLocation;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;
use CIBlockElement;

/**
 * Пользовательский тип свойства: ссылки на процедуры врача с попапом записи.
 */
class ProcedureBookingProperty
{
    private static bool $assetsLoaded = false;

    /**
     * Описание типа для OnIBlockPropertyBuildList.
     *
     * @return array<string, mixed>
     */
    public static function GetUserTypeDescription(): array
    {
        Loc::loadMessages(__FILE__);

        return [
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'OtusProcedureBooking',
            'DESCRIPTION' => Loc::getMessage('OTUS_BOOKING_USER_TYPE_NAME'),
            'GetPropertyFieldHtml' => [self::class, 'GetPropertyFieldHtml'],
            'GetAdminListViewHTML' => [self::class, 'GetAdminListViewHTML'],
            'GetPublicViewHTML' => [self::class, 'GetPublicViewHTML'],
            'GetSettingsHTML' => [self::class, 'GetSettingsHTML'],
            'PrepareSettings' => [self::class, 'PrepareSettings'],
        ];
    }

    /**
     * Подготавливает настройки свойства.
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     *
     * @return array<string, string>
     */
    public static function PrepareSettings($arProperty): array
    {
        $raw = $arProperty['USER_TYPE_SETTINGS'] ?? [];

        if (!is_array($raw)) {
            $raw = [];
        }

        return self::normalizeSettings($raw);
    }

    /**
     * HTML настроек свойства в админке инфоблока.
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, string> $strHTMLControlName Имена полей формы
     * @param bool $bVarsFromForm Признак данных из POST
     *
     * @return string
     */
    public static function GetSettingsHTML($arProperty, $strHTMLControlName, &$bVarsFromForm): string
    {
        Loc::loadMessages(__FILE__);

        $settings = $bVarsFromForm
            ? self::normalizeSettings($_REQUEST[$strHTMLControlName['NAME']] ?? [])
            : self::PrepareSettings($arProperty);

        $name = htmlspecialcharsbx($strHTMLControlName['NAME']);

        $rows = [
            'BOOKING_IBLOCK_CODE' => Loc::getMessage('OTUS_BOOKING_SETTINGS_BOOKING_IBLOCK'),
            'PROCEDURES_PROPERTY_CODE' => Loc::getMessage('OTUS_BOOKING_SETTINGS_PROCEDURES_PROP'),
            'PATIENT_PROPERTY_CODE' => Loc::getMessage('OTUS_BOOKING_SETTINGS_PATIENT_PROP'),
            'TIME_PROPERTY_CODE' => Loc::getMessage('OTUS_BOOKING_SETTINGS_TIME_PROP'),
            'PROCEDURE_PROPERTY_CODE' => Loc::getMessage('OTUS_BOOKING_SETTINGS_PROCEDURE_PROP'),
        ];

        $html = '';

        foreach ($rows as $code => $label) {
            $value = htmlspecialcharsbx($settings[$code] ?? '');
            $html .= '<tr><td>' . $label . ':</td><td>';
            $html .= '<input type="text" size="30" name="' . $name . '[' . $code . ']" value="' . $value . '">';
            $html .= '</td></tr>';
        }

        return $html;
    }

    /**
     * HTML в форме редактирования элемента (поле не заполняется вручную).
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, mixed> $arValue Текущее значение
     * @param array<string, string> $strHTMLControlName Имена полей
     *
     * @return string
     */
    public static function GetPropertyFieldHtml($arProperty, $arValue, $strHTMLControlName): string
    {
        Loc::loadMessages(__FILE__);

        return '<input type="hidden" name="' . htmlspecialcharsbx($strHTMLControlName['VALUE']) . '" value="">'
            . '<span class="adm-info-message">' . Loc::getMessage('OTUS_BOOKING_EDIT_FORM_HINT') . '</span>';
    }

    /**
     * HTML в списке элементов (админка и универсальные списки).
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, mixed> $arValue Значение свойства
     * @param array<string, string> $strHTMLControlName Управляющие параметры
     *
     * @return string
     */
    public static function GetAdminListViewHTML($arProperty, $arValue, $strHTMLControlName): string
    {
        return self::renderListLinks($arProperty, $arValue);
    }

    /**
     * HTML в публичной части (список в сервисах CRM).
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, mixed> $arValue Значение свойства
     * @param array<string, string> $strHTMLControlName Управляющие параметры
     *
     * @return string
     */
    public static function GetPublicViewHTML($arProperty, $arValue, $strHTMLControlName): string
    {
        return self::renderListLinks($arProperty, $arValue);
    }

    /**
     * Формирует ссылки на процедуры.
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, mixed> $arValue Значение свойства
     *
     * @return string
     */
    private static function renderListLinks(array $arProperty, array $arValue): string
    {
        Loc::loadMessages(__FILE__);

        if (!Loader::includeModule('iblock')) {
            return '&nbsp;';
        }

        $doctorIblockId = (int)$arProperty['IBLOCK_ID'];
        $elementId = self::resolveElementId($arProperty, $arValue, $doctorIblockId);
        if ($elementId <= 0) {
            return '&nbsp;';
        }

        $settings = self::PrepareSettings($arProperty);
        $procedures = self::loadDoctorProcedures($elementId, $doctorIblockId, $settings);

        if ($procedures === []) {
            return Loc::getMessage('OTUS_BOOKING_NO_PROCEDURES');
        }

        self::loadAssets($settings);

        $parts = [];
        foreach ($procedures as $procedure) {
            $parts[] = '<a href="javascript:void(0);" class="otus-procedure-booking-link"'
                . ' data-doctor-id="' . $elementId . '"'
                . ' data-procedure-id="' . (int)$procedure['ID'] . '"'
                . ' data-procedure-name="' . htmlspecialcharsbx($procedure['NAME']) . '">'
                . htmlspecialcharsbx($procedure['NAME'])
                . '</a>';
        }

        return implode('<br>', $parts);
    }

    /**
     * Определяет ID элемента строки списка.
     *
     * @param array<string, mixed> $arProperty Метаданные свойства
     * @param array<string, mixed> $arValue Значение свойства
     *
     * @return int
     */
    private static function resolveElementId(array $arProperty, array $arValue, int $doctorIblockId): int
    {
        if (!empty($arProperty['ELEMENT_ID'])) {
            return (int)$arProperty['ELEMENT_ID'];
        }

        if (!empty($arValue['ELEMENT_ID'])) {
            return (int)$arValue['ELEMENT_ID'];
        }

        if (!empty($arValue['ELEMENT']['ID'])) {
            return (int)$arValue['ELEMENT']['ID'];
        }

        if (!empty($arValue['VALUE'])) {
            $candidateId = (int)$arValue['VALUE'];
            if ($candidateId > 0 && self::isDoctorElement($candidateId, $doctorIblockId)) {
                return $candidateId;
            }
        }

        return 0;
    }

    /**
     * Проверяет, что элемент принадлежит инфоблоку врачей.
     *
     * @param int $elementId ID элемента
     * @param int $doctorIblockId ID инфоблока врачей
     *
     * @return bool
     */
    private static function isDoctorElement(int $elementId, int $doctorIblockId): bool
    {
        if ($elementId <= 0 || $doctorIblockId <= 0) {
            return false;
        }

        $row = CIBlockElement::GetList(
            [],
            ['ID' => $elementId, 'IBLOCK_ID' => $doctorIblockId],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();

        return is_array($row);
    }

    /**
     * Загружает процедуры врача по коду свойства привязки.
     *
     * @param int $doctorId ID врача
     * @param int $iblockId ID инфоблока врачей
     * @param array<string, string> $settings Настройки типа свойства
     *
     * @return array<int, array{ID: int, NAME: string}>
     */
    private static function loadDoctorProcedures(int $doctorId, int $iblockId, array $settings): array
    {
        $linkCode = $settings['PROCEDURES_PROPERTY_CODE'] ?: 'PROC_IDS';
        $procedureIds = [];

        $propertyResult = CIBlockElement::GetProperty(
            $iblockId,
            $doctorId,
            ['sort' => 'asc'],
            ['CODE' => $linkCode]
        );

        while ($row = $propertyResult->Fetch()) {
            if ($row['VALUE'] === '' || $row['VALUE'] === null) {
                continue;
            }
            $procedureIds[] = (int)$row['VALUE'];
        }

        $procedureIds = array_values(array_unique(array_filter($procedureIds)));

        if ($procedureIds === []) {
            return [];
        }

        $proceduresIblockId = self::resolveProceduresIblockId($iblockId, $settings, $linkCode);
        if ($proceduresIblockId <= 0) {
            return [];
        }

        $result = [];
        $res = CIBlockElement::GetList(
            ['NAME' => 'ASC'],
            [
                'IBLOCK_ID' => $proceduresIblockId,
                'ID' => $procedureIds,
                'ACTIVE' => 'Y',
            ],
            false,
            false,
            ['ID', 'NAME']
        );

        while ($item = $res->Fetch()) {
            $result[] = [
                'ID' => (int)$item['ID'],
                'NAME' => (string)$item['NAME'],
            ];
        }

        return $result;
    }

    /**
     * ID инфоблока процедур из настройки свойства PROC_IDS или по коду procedures.
     *
     * @param int $doctorIblockId ID инфоблока врачей
     * @param array<string, string> $settings Настройки типа свойства
     * @param string $linkPropertyCode Код свойства привязки
     *
     * @return int
     */
    private static function resolveProceduresIblockId(
        int $doctorIblockId,
        array $settings,
        string $linkPropertyCode
    ): int {
        $propertyRow = \CIBlockProperty::GetList(
            [],
            [
                'IBLOCK_ID' => $doctorIblockId,
                'CODE' => $linkPropertyCode,
            ]
        )->Fetch();

        if (is_array($propertyRow) && (int)$propertyRow['LINK_IBLOCK_ID'] > 0) {
            return (int)$propertyRow['LINK_IBLOCK_ID'];
        }

        $code = $settings['PROCEDURES_IBLOCK_CODE'] ?? 'procedures';

        $iblock = \Bitrix\Iblock\IblockTable::getList([
            'filter' => [
                '=CODE' => $code,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return $iblock ? (int)$iblock['ID'] : 0;
    }

    /**
     * Подключает JS и передаёт настройки в BX.
     *
     * @param array<string, string> $settings Настройки типа свойства
     *
     * @return void
     */
    private static function loadAssets(array $settings): void
    {
        if (self::$assetsLoaded) {
            return;
        }

        self::$assetsLoaded = true;

        \CJSCore::Init(['date']);
        Extension::load('otus.booking');

        Asset::getInstance()->addString(
            '<script>window.OTUS_BOOKING_SETTINGS = ' . Json::encode($settings) . ';</script>',
            false,
            AssetLocation::AFTER_JS
        );
    }

    /**
     * Значения настроек по умолчанию.
     *
     * @param array<string, mixed> $input Входные настройки
     *
     * @return array<string, string>
     */
    private static function normalizeSettings(array $input): array
    {
        $defaults = [
            'BOOKING_IBLOCK_CODE' => 'booking',
            'PROCEDURES_PROPERTY_CODE' => 'PROC_IDS',
            'PATIENT_PROPERTY_CODE' => 'PATIENT_FIO',
            'TIME_PROPERTY_CODE' => 'BOOKING_TIME',
            'PROCEDURE_PROPERTY_CODE' => 'PROCEDURE_ID',
        ];

        $result = [];

        foreach ($defaults as $key => $default) {
            $value = isset($input[$key]) ? trim((string)$input[$key]) : '';
            $result[$key] = $value !== '' ? $value : $default;
        }

        return $result;
    }
}