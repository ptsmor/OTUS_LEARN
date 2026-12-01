<?php

namespace App\Booking;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use CIBlockElement;

/**
 * Создание записей в инфоблоке «Бронирование».
 */
class BookingService
{
    /**
     * Сохраняет бронирование.
     *
     * @param array<string, string> $settings Коды инфоблока и свойств (из настроек типа поля)
     * @param int $doctorId ID врача
     * @param int $procedureId ID процедуры
     * @param string $patientName ФИО пациента
     * @param string $bookingTimeRaw Дата/время из формы
     *
     * @return array{success: bool, elementId?: int, errors?: array<int, string>}
     */
    public function create(
        array $settings,
        int $doctorId,
        int $procedureId,
        string $patientName,
        string $bookingTimeRaw
    ): array {
        Loc::loadMessages(__FILE__);

        if (!Loader::includeModule('iblock')) {
            return ['success' => false, 'errors' => ['Модуль iblock не подключён']];
        }

        $patientName = trim($patientName);
        $bookingTimeRaw = trim($bookingTimeRaw);

        if ($patientName === '') {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_PATIENT_REQUIRED')]];
        }

        if ($bookingTimeRaw === '') {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_TIME_REQUIRED')]];
        }

        if ($procedureId <= 0) {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_PROCEDURE_REQUIRED')]];
        }

        $bookingTime = $this->parseDateTime($bookingTimeRaw);
        if ($bookingTime === null) {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_TIME_INVALID')]];
        }

        $iblockId = $this->resolveIblockId($settings['BOOKING_IBLOCK_CODE'] ?? 'booking');
        if ($iblockId <= 0) {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_IBLOCK_NOT_FOUND')]];
        }

        $timeProp = $settings['TIME_PROPERTY_CODE'] ?? 'BOOKING_TIME';
        $timeForDb = $bookingTime->format('Y-m-d H:i:s');

        if ($this->isTimeBusy($iblockId, $timeProp, $timeForDb)) {
            return ['success' => false, 'errors' => [Loc::getMessage('OTUS_BOOKING_TIME_BUSY')]];
        }

        $patientProp = $settings['PATIENT_PROPERTY_CODE'] ?? 'PATIENT_FIO';
        $procedureProp = $settings['PROCEDURE_PROPERTY_CODE'] ?? 'PROCEDURE_ID';

        $fields = [
            'IBLOCK_ID' => $iblockId,
            'NAME' => Loc::getMessage('OTUS_BOOKING_ELEMENT_NAME', ['#PATIENT#' => $patientName]),
            'ACTIVE' => 'Y',
            'PROPERTY_VALUES' => [
                $patientProp => $patientName,
                $timeProp => $timeForDb,
                $procedureProp => $procedureId,
            ],
        ];

        $element = new CIBlockElement();
        $elementId = (int)$element->Add($fields);

        if ($elementId <= 0) {
            $error = trim((string)$element->LAST_ERROR);
            if ($error === '') {
                $error = Loc::getMessage('OTUS_BOOKING_SAVE_ERROR');
            }

            return ['success' => false, 'errors' => [$error]];
        }

        return ['success' => true, 'elementId' => $elementId];
    }

    /**
     * Возвращает ID инфоблока по символьному коду.
     *
     * @param string $code Код инфоблока
     *
     * @return int
     */
    private function resolveIblockId(string $code): int
    {
        if ($code === '') {
            return 0;
        }

        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => $code,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return $row ? (int)$row['ID'] : 0;
    }

    /**
     * Парсит дату/время из строки формы.
     *
     * @param string $raw Строка даты
     *
     * @return DateTime|null
     */
    private function parseDateTime(string $raw): ?DateTime
    {
        if (function_exists('MakeTimeStamp')) {
            $timestamp = (int)MakeTimeStamp($raw, 'FULL');
            if ($timestamp <= 0) {
                $timestamp = (int)MakeTimeStamp($raw, 'SHORT');
            }
            if ($timestamp > 0) {
                return DateTime::createFromTimestamp($timestamp);
            }
        }

        $formats = [
            'd.m.Y H:i:s',
            'd.m.Y H:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
        ];

        foreach ($formats as $format) {
            try {
                $value = new DateTime($raw, $format);
                if ($value->getTimestamp() > 0) {
                    return $value;
                }
            } catch (\Exception) {
                continue;
            }
        }

        return null;
    }

    /**
     * Проверяет, занято ли время.
     *
     * @param int $iblockId ID инфоблока бронирования
     * @param string $timePropertyCode Код свойства времени
     * @param string $timeForDb Значение времени для сравнения
     *
     * @return bool
     */
    private function isTimeBusy(int $iblockId, string $timePropertyCode, string $timeForDb): bool
    {
        $res = CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'PROPERTY_' . $timePropertyCode => $timeForDb,
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        );

        return (bool)$res->Fetch();
    }
}