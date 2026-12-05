<?php

namespace Otus\Autoservice\Rest;

use App\Debug\Log;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Rest\RestException;
use Otus\Autoservice\Service\GarageService;
use Otus\Autoservice\Service\HighloadDirectory;
use Otus\Autoservice\VehicleTable;

Loader::includeModule('rest');

/**
 * REST CRUD для таблицы автомобилей гаража.
 */
class VehicleService extends \IRestService
{
    public const SCOPE = 'otusautoservice';

    public const METHOD_LIST = 'otusautoservice.vehicle.list';

    public const METHOD_ADD = 'otusautoservice.vehicle.add';

    public const METHOD_UPDATE = 'otusautoservice.vehicle.update';

    public const METHOD_DELETE = 'otusautoservice.vehicle.delete';

    private const LOG_FILE = 'otus_autoservice_rest_vehicle';

    private const ALLOWED_SELECT = [
        'ID',
        'CONTACT_ID',
        'BRAND_ID',
        'MODEL_ID',
        'PLATE_NUMBER',
        'YEAR',
        'COLOR',
        'MILEAGE',
        'DATE_CREATE',
        'CREATED_BY',
    ];

    /**
     * Регистрация scope и методов в REST API.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function onRestServiceBuildDescription(): array
    {
        Loc::loadMessages(__FILE__);

        return [
            self::SCOPE => [
                self::METHOD_LIST => [
                    'callback' => [__CLASS__, 'getList'],
                    'options' => [],
                ],
                self::METHOD_ADD => [
                    'callback' => [__CLASS__, 'add'],
                    'options' => [],
                ],
                self::METHOD_UPDATE => [
                    'callback' => [__CLASS__, 'update'],
                    'options' => [],
                ],
                self::METHOD_DELETE => [
                    'callback' => [__CLASS__, 'delete'],
                    'options' => [],
                ],
            ],
        ];
    }

    /**
     * Список автомобилей с фильтром и постраничной навигацией.
     *
     * @param array<string, mixed> $query Параметры: filter, order, select
     * @param int $start Смещение постраничной навигации
     * @param \CRestServer $server Контекст REST-вызова
     *
     * @return array<string, mixed>
     */
    public static function getList(array $query, int $start, \CRestServer $server): array
    {
        Loc::loadMessages(__FILE__);
        self::ensureModule();

        $nav = static::getNavData($start, true);
        $filter = self::normalizeFilter($query['filter'] ?? []);

        $contactId = (int)($filter['CONTACT_ID'] ?? $filter['=CONTACT_ID'] ?? 0);
        if ($contactId <= 0) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_CONTACT_ID_REQUIRED'),
                'CONTACT_ID_REQUIRED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $garage = new GarageService();
        if (!$garage->canViewGarage($contactId)) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_ACCESS_DENIED'),
                'ACCESS_DENIED',
                \CRestServer::STATUS_FORBIDDEN
            );
        }

        $ormFilter = ['=CONTACT_ID' => $contactId];
        if (isset($filter['ID'])) {
            $ormFilter['=ID'] = (int)$filter['ID'];
        }

        $order = self::normalizeOrder($query['order'] ?? ['ID' => 'DESC']);
        $select = self::normalizeSelect($query['select'] ?? self::ALLOWED_SELECT);

        $dbResult = VehicleTable::getList([
            'filter' => $ormFilter,
            'order' => $order,
            'select' => $select,
            'limit' => $nav['limit'],
            'offset' => $nav['offset'],
            'count_total' => true,
        ]);

        $rows = [];
        while ($row = $dbResult->fetch()) {
            $rows[] = self::enrichRow($row);
        }

        $payload = static::setNavData($rows, [
            'count' => $dbResult->getCount(),
            'offset' => $nav['offset'],
        ]);

        self::writeLog(self::METHOD_LIST, $query, $payload);

        return $payload;
    }

    /**
     * Добавление автомобиля в гараж контакта.
     *
     * @param array<string, mixed> $query Параметр fields — поля записи
     * @param int $start Не используется
     * @param \CRestServer $server Контекст REST-вызова
     *
     * @return array<string, mixed>
     */
    public static function add(array $query, int $start, \CRestServer $server): array
    {
        Loc::loadMessages(__FILE__);
        self::ensureModule();

        $fields = self::extractFields($query);
        $contactId = (int)($fields['CONTACT_ID'] ?? 0);
        if ($contactId <= 0) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_CONTACT_ID_REQUIRED'),
                'CONTACT_ID_REQUIRED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $garage = new GarageService();
        $saveResult = $garage->addVehicle($contactId, $fields);
        if (!$saveResult->isSuccess()) {
            $message = implode('; ', $saveResult->getErrorMessages());
            self::writeLog(self::METHOD_ADD, $query, ['error' => $message]);
            throw new RestException(
                $message,
                'VEHICLE_ADD_FAILED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $id = (int)($saveResult->getData()['ID'] ?? 0);
        $payload = ['id' => $id];
        self::writeLog(self::METHOD_ADD, $query, $payload);

        return $payload;
    }

    /**
     * Обновление автомобиля по идентификатору.
     *
     * @param array<string, mixed> $query id и fields
     * @param int $start Не используется
     * @param \CRestServer $server Контекст REST-вызова
     *
     * @return array<string, mixed>
     */
    public static function update(array $query, int $start, \CRestServer $server): array
    {
        Loc::loadMessages(__FILE__);
        self::ensureModule();

        $id = (int)($query['id'] ?? 0);
        if ($id <= 0) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_ID_REQUIRED'),
                'ID_REQUIRED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $vehicle = VehicleTable::getByPrimary($id)->fetch();
        if (!$vehicle) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_VEHICLE_NOT_FOUND'),
                'NOT_FOUND',
                \CRestServer::STATUS_NOT_FOUND
            );
        }

        $contactId = (int)$vehicle['CONTACT_ID'];
        $garage = new GarageService();
        if (!$garage->canEditGarage($contactId)) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_ACCESS_DENIED'),
                'ACCESS_DENIED',
                \CRestServer::STATUS_FORBIDDEN
            );
        }

        $fields = self::extractFields($query);
        $updateFields = self::buildUpdateFields($vehicle, $fields);

        $updateResult = VehicleTable::update($id, $updateFields);
        if (!$updateResult->isSuccess()) {
            $message = implode('; ', $updateResult->getErrorMessages());
            self::writeLog(self::METHOD_UPDATE, $query, ['error' => $message]);
            throw new RestException(
                $message,
                'VEHICLE_UPDATE_FAILED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $payload = ['id' => $id, 'updated' => true];
        self::writeLog(self::METHOD_UPDATE, $query, $payload);

        return $payload;
    }

    /**
     * Удаление автомобиля по идентификатору.
     *
     * @param array<string, mixed> $query Параметр id
     * @param int $start Не используется
     * @param \CRestServer $server Контекст REST-вызова
     *
     * @return array<string, mixed>
     */
    public static function delete(array $query, int $start, \CRestServer $server): array
    {
        Loc::loadMessages(__FILE__);
        self::ensureModule();

        $id = (int)($query['id'] ?? 0);
        if ($id <= 0) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_ID_REQUIRED'),
                'ID_REQUIRED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $vehicle = VehicleTable::getByPrimary($id)->fetch();
        if (!$vehicle) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_VEHICLE_NOT_FOUND'),
                'NOT_FOUND',
                \CRestServer::STATUS_NOT_FOUND
            );
        }

        $garage = new GarageService();
        if (!$garage->canEditGarage((int)$vehicle['CONTACT_ID'])) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_ACCESS_DENIED'),
                'ACCESS_DENIED',
                \CRestServer::STATUS_FORBIDDEN
            );
        }

        $deleteResult = VehicleTable::delete($id);
        if (!$deleteResult->isSuccess()) {
            $message = implode('; ', $deleteResult->getErrorMessages());
            self::writeLog(self::METHOD_DELETE, $query, ['error' => $message]);
            throw new RestException(
                $message,
                'VEHICLE_DELETE_FAILED',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $payload = ['id' => $id, 'deleted' => true];
        self::writeLog(self::METHOD_DELETE, $query, $payload);

        return $payload;
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    private static function extractFields(array $query): array
    {
        $fields = $query['fields'] ?? $query;
        if (!is_array($fields)) {
            return [];
        }

        unset($fields['id'], $fields['auth'], $fields['start']);

        return $fields;
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private static function buildUpdateFields(array $existing, array $fields): array
    {
        $allowed = ['BRAND_ID', 'MODEL_ID', 'PLATE_NUMBER', 'YEAR', 'COLOR', 'MILEAGE'];
        $update = [];
        foreach ($allowed as $code) {
            if (!array_key_exists($code, $fields)) {
                continue;
            }
            $update[$code] = $fields[$code];
        }

        $brandId = (int)($update['BRAND_ID'] ?? $existing['BRAND_ID']);
        $modelId = (int)($update['MODEL_ID'] ?? $existing['MODEL_ID']);
        if (!HighloadDirectory::isModelOfBrand($modelId, $brandId)) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_MODEL_BRAND_MISMATCH'),
                'MODEL_BRAND_MISMATCH',
                \CRestServer::STATUS_WRONG_REQUEST
            );
        }

        if (isset($update['PLATE_NUMBER'])) {
            $update['PLATE_NUMBER'] = trim((string)$update['PLATE_NUMBER']);
        }
        if (isset($update['COLOR'])) {
            $update['COLOR'] = trim((string)$update['COLOR']);
        }
        if (isset($update['MILEAGE'])) {
            $update['MILEAGE'] = max(0, (int)$update['MILEAGE']);
        }
        if (isset($update['YEAR'])) {
            $year = (int)$update['YEAR'];
            $update['YEAR'] = $year > 0 ? $year : null;
        }

        return $update;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     */
    private static function normalizeFilter(array $filter): array
    {
        $normalized = [];
        foreach ($filter as $key => $value) {
            if (is_string($key) && str_starts_with($key, '=')) {
                $normalized[substr($key, 1)] = $value;
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed>|string $order
     *
     * @return array<string, string>
     */
    private static function normalizeOrder($order): array
    {
        if (!is_array($order) || $order === []) {
            return ['ID' => 'DESC'];
        }

        $result = [];
        foreach ($order as $field => $direction) {
            $fieldCode = strtoupper((string)$field);
            if (!in_array($fieldCode, self::ALLOWED_SELECT, true)) {
                continue;
            }
            $dir = strtoupper((string)$direction) === 'ASC' ? 'ASC' : 'DESC';
            $result[$fieldCode] = $dir;
        }

        return $result !== [] ? $result : ['ID' => 'DESC'];
    }

    /**
     * @param mixed $select
     *
     * @return array<int, string>
     */
    private static function normalizeSelect($select): array
    {
        if (!is_array($select)) {
            return self::ALLOWED_SELECT;
        }

        $fields = [];
        foreach ($select as $key => $value) {
            $code = is_int($key) ? strtoupper((string)$value) : strtoupper((string)$key);
            if (in_array($code, self::ALLOWED_SELECT, true)) {
                $fields[] = $code;
            }
        }

        return $fields !== [] ? $fields : self::ALLOWED_SELECT;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function enrichRow(array $row): array
    {
        $row['BRAND_NAME'] = HighloadDirectory::getBrandName((int)($row['BRAND_ID'] ?? 0));
        $row['MODEL_NAME'] = HighloadDirectory::getModelName((int)($row['MODEL_ID'] ?? 0));

        return $row;
    }

    /**
     * @param array<string, mixed> $query
     * @param mixed $result
     */
    private static function writeLog(string $method, array $query, $result): void
    {
        if (!class_exists(Log::class)) {
            return;
        }

        $message = Loc::getMessage('OTUS_AUTO_REST_LOG_ENTRY', [
            '#METHOD#' => $method,
            '#QUERY#' => print_r($query, true),
            '#RESULT#' => print_r($result, true),
        ]);

        Log::addLog($message, false, self::LOG_FILE);
    }

    private static function ensureModule(): void
    {
        if (!Loader::includeModule('otus.autoservice')) {
            throw new RestException(
                Loc::getMessage('OTUS_AUTO_REST_MODULE_REQUIRED'),
                'MODULE_NOT_INSTALLED',
                \CRestServer::STATUS_INTERNAL
            );
        }
    }
}