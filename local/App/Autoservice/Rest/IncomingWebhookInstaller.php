<?php

namespace App\Autoservice\Rest;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use Bitrix\Rest\APAuth\PasswordTable;
use Bitrix\Rest\APAuth\PermissionTable;
use Bitrix\Rest\Engine\ScopeManager;
use Bitrix\Rest\Preset\IntegrationTable;
use Otus\Autoservice\Rest\VehicleService;

/**
 * Входящие вебхуки с генератором запросов для REST CRUD гаража.
 */
class IncomingWebhookInstaller
{
    public const MARKER = 'OTUS_AUTO_VEHICLE_REST';

    public const TITLE_PREFIX = 'REST гараж:';

    private const ELEMENT_CODE = 'in-hook';

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function webhookDefinitions(): array
    {
        Loc::loadMessages(__FILE__);

        $samples = VehicleRestSampleData::resolve();
        $hints = VehicleRestCrudTester::generatorHints($samples);

        return [
            'list' => [
                'title' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_LIST_TITLE'),
                'method' => VehicleService::METHOD_LIST,
                'items' => self::hintItems($hints[VehicleService::METHOD_LIST] ?? []),
            ],
            'add' => [
                'title' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_ADD_TITLE'),
                'method' => VehicleService::METHOD_ADD,
                'items' => self::hintItems($hints[VehicleService::METHOD_ADD] ?? []),
            ],
            'update' => [
                'title' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_UPDATE_TITLE'),
                'method' => VehicleService::METHOD_UPDATE,
                'items' => self::hintItems($hints[VehicleService::METHOD_UPDATE] ?? []),
            ],
            'delete' => [
                'title' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_DELETE_TITLE'),
                'method' => VehicleService::METHOD_DELETE,
                'items' => self::hintItems($hints[VehicleService::METHOD_DELETE] ?? []),
            ],
        ];
    }

    /**
     * @param array<string, string> $hint
     *
     * @return array<int, array<string, string>>
     */
    private static function hintItems(array $hint): array
    {
        $items = [];
        foreach ($hint as $title => $value) {
            $items[] = [
                'title' => (string)$title,
                'value' => (string)$value,
            ];
        }

        return $items;
    }

    /**
     * Устанавливает вебхуки от имени пользователя и сбрасывает кэш scope.
     *
     * @param int $userId ID владельца вебхуков (обычно администратор)
     *
     * @return array<string, array<string, mixed>>
     */
    public static function ensureWebhooks(int $userId): array
    {
        Loc::loadMessages(__FILE__);

        if ($userId <= 0) {
            return ['error' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_USER_REQUIRED')];
        }

        if (!Loader::includeModule('rest')) {
            return ['error' => Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_REST_REQUIRED')];
        }

        ScopeManager::cleanCache();
        self::deduplicateVehicleRestWebhooks();

        $installed = [];
        foreach (self::webhookDefinitions() as $code => $definition) {
            $row = self::saveWebhook($userId, $code, $definition);
            if ($row !== null) {
                $installed[$code] = $row;
            }
        }

        return $installed;
    }

    /**
     * Установленные входящие вебхуки REST гаража.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getInstalledWebhooks(): array
    {
        if (!Loader::includeModule('rest')) {
            return [];
        }

        $result = [];
        $rows = IntegrationTable::getList([
            'filter' => ['=ELEMENT_CODE' => self::ELEMENT_CODE],
            'order' => ['ID' => 'ASC'],
        ]);

        while ($row = $rows->fetch()) {
            if (!self::belongsToVehicleRest($row)) {
                continue;
            }

            $code = self::resolveWebhookCode($row);
            if ($code === '' || isset($result[$code])) {
                continue;
            }

            $result[$code] = self::mapIntegrationRow($row);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $definition
     *
     * @return array<string, mixed>|null
     */
    private static function saveWebhook(int $userId, string $code, array $definition): ?array
    {
        $title = (string)$definition['title'];
        $existing = self::findExistingWebhook($code, $title);

        $passwordId = null;
        if (is_array($existing) && (int)($existing['PASSWORD_ID'] ?? 0) > 0) {
            $passwordId = (int)$existing['PASSWORD_ID'];
        } else {
            $passwordId = self::createPassword($userId, $title);
            if ($passwordId === null) {
                return null;
            }
        }

        $fields = [
            'USER_ID' => $userId,
            'ELEMENT_CODE' => self::ELEMENT_CODE,
            'TITLE' => $title,
            'PASSWORD_ID' => $passwordId,
            'METHOD' => (string)$definition['method'],
            'SCOPE' => [VehicleService::SCOPE],
            'QUERY' => [
                [
                    'CODE' => 'params',
                    'METHOD' => (string)$definition['method'],
                    'METHOD_DOWNLOAD_EXAMPLE_TYPE' => 'query',
                    'ITEMS' => $definition['items'],
                ],
            ],
            'OUTGOING_NEEDED' => 'N',
            'WIDGET_NEEDED' => 'N',
            'APPLICATION_NEEDED' => 'N',
        ];

        if (is_array($existing) && (int)($existing['ID'] ?? 0) > 0) {
            $save = IntegrationTable::update((int)$existing['ID'], $fields);
            $integrationId = (int)$existing['ID'];
        } else {
            $save = IntegrationTable::add($fields);
            $integrationId = $save->isSuccess() ? (int)$save->getId() : 0;
        }

        if (!$save->isSuccess() || $integrationId <= 0) {
            return null;
        }

        self::ensurePasswordComment($passwordId);

        $row = IntegrationTable::getByPrimary($integrationId)->fetch();
        if (!is_array($row)) {
            return null;
        }

        $mapped = self::mapIntegrationRow($row);
        $mapped['code'] = $code;

        return $mapped;
    }

    private static function createPassword(int $userId, string $title): ?int
    {
        $password = PasswordTable::generatePassword();
        $add = PasswordTable::add([
            'USER_ID' => $userId,
            'PASSWORD' => $password,
            'ACTIVE' => PasswordTable::ACTIVE,
            'DATE_CREATE' => new DateTime(),
            'TITLE' => $title,
            'COMMENT' => self::MARKER,
        ]);

        if (!$add->isSuccess()) {
            return null;
        }

        $passwordId = (int)$add->getId();
        PermissionTable::add([
            'PASSWORD_ID' => $passwordId,
            'PERM' => VehicleService::SCOPE,
        ]);

        return $passwordId;
    }

    private static function ensurePasswordComment(int $passwordId): void
    {
        $row = PasswordTable::getByPrimary($passwordId)->fetch();
        if (!is_array($row)) {
            return;
        }

        if ((string)($row['COMMENT'] ?? '') === self::MARKER) {
            return;
        }

        PasswordTable::update($passwordId, ['COMMENT' => self::MARKER]);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function mapIntegrationRow(array $row): array
    {
        $integrationId = (int)($row['ID'] ?? 0);
        $userId = (int)($row['USER_ID'] ?? 0);
        $passwordId = (int)($row['PASSWORD_ID'] ?? 0);
        $password = '';

        if ($passwordId > 0) {
            $passwordRow = PasswordTable::getByPrimary($passwordId)->fetch();
            if (is_array($passwordRow)) {
                $password = (string)($passwordRow['PASSWORD'] ?? '');
            }
        }

        $query = $row['QUERY'] ?? [];
        $method = VehicleService::METHOD_LIST;
        if (is_array($query) && isset($query[0]['METHOD'])) {
            $method = (string)$query[0]['METHOD'];
        }

        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $callUrl = $password !== '' && $userId > 0
            ? sprintf('%s://%s/rest/%d/%s/%s', $scheme, $host, $userId, $password, $method)
            : '';

        return [
            'id' => $integrationId,
            'userId' => $userId,
            'passwordId' => $passwordId,
            'title' => (string)($row['TITLE'] ?? ''),
            'method' => $method,
            'editUrl' => '/devops/edit/' . self::ELEMENT_CODE . '/' . $integrationId . '/',
            'callUrl' => $callUrl,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function findExistingWebhook(string $code, string $title): ?array
    {
        $byTitle = IntegrationTable::getList([
            'filter' => [
                '=ELEMENT_CODE' => self::ELEMENT_CODE,
                '=TITLE' => $title,
            ],
            'order' => ['ID' => 'ASC'],
            'limit' => 1,
        ])->fetch();
        if (is_array($byTitle)) {
            return $byTitle;
        }

        $rows = IntegrationTable::getList([
            'filter' => ['=ELEMENT_CODE' => self::ELEMENT_CODE],
            'order' => ['ID' => 'ASC'],
        ]);
        while ($row = $rows->fetch()) {
            if (!self::belongsToVehicleRest($row)) {
                continue;
            }
            if (self::resolveWebhookCode($row) === $code) {
                return $row;
            }
        }

        return null;
    }

    private static function deduplicateVehicleRestWebhooks(): void
    {
        $rows = IntegrationTable::getList([
            'filter' => ['=ELEMENT_CODE' => self::ELEMENT_CODE],
            'order' => ['ID' => 'ASC'],
        ]);

        $keepByCode = [];
        $duplicates = [];
        while ($row = $rows->fetch()) {
            if (!self::belongsToVehicleRest($row)) {
                continue;
            }
            $code = self::resolveWebhookCode($row);
            if ($code === '') {
                continue;
            }
            if (!isset($keepByCode[$code])) {
                $keepByCode[$code] = (int)$row['ID'];
                continue;
            }
            $duplicates[] = $row;
        }

        foreach ($duplicates as $row) {
            $integrationId = (int)$row['ID'];
            $passwordId = (int)($row['PASSWORD_ID'] ?? 0);
            IntegrationTable::delete($integrationId);
            if ($passwordId > 0) {
                $stillLinked = IntegrationTable::getList([
                    'filter' => ['=PASSWORD_ID' => $passwordId],
                    'limit' => 1,
                ])->fetch();
                if (!$stillLinked) {
                    PasswordTable::delete($passwordId);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function belongsToVehicleRest(array $row): bool
    {
        $passwordId = (int)($row['PASSWORD_ID'] ?? 0);
        if ($passwordId > 0) {
            $passwordRow = PasswordTable::getByPrimary($passwordId)->fetch();
            if (is_array($passwordRow) && (string)($passwordRow['COMMENT'] ?? '') === self::MARKER) {
                return true;
            }
        }

        $title = (string)($row['TITLE'] ?? '');
        if (str_starts_with($title, self::TITLE_PREFIX) || str_contains($title, 'ДЗ #12: REST')) {
            return true;
        }

        return self::detectCodeByMethod($row) !== '';
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function resolveWebhookCode(array $row): string
    {
        $byTitle = self::detectCodeByTitle((string)($row['TITLE'] ?? ''));
        if ($byTitle !== '') {
            return $byTitle;
        }

        return self::detectCodeByMethod($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function detectCodeByMethod(array $row): string
    {
        $query = $row['QUERY'] ?? [];
        if (!is_array($query) || !isset($query[0]['METHOD'])) {
            return '';
        }

        $method = mb_strtolower((string)$query[0]['METHOD']);
        $map = [
            mb_strtolower(VehicleService::METHOD_LIST) => 'list',
            mb_strtolower(VehicleService::METHOD_ADD) => 'add',
            mb_strtolower(VehicleService::METHOD_UPDATE) => 'update',
            mb_strtolower(VehicleService::METHOD_DELETE) => 'delete',
        ];

        return $map[$method] ?? '';
    }

    private static function detectCodeByTitle(string $title): string
    {
        Loc::loadMessages(__FILE__);
        $map = [
            Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_LIST_TITLE') => 'list',
            Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_ADD_TITLE') => 'add',
            Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_UPDATE_TITLE') => 'update',
            Loc::getMessage('OTUS_AUTO_REST_WEBHOOK_DELETE_TITLE') => 'delete',
            'ДЗ #12: REST — список автомобилей' => 'list',
            'ДЗ #12: REST — добавление автомобиля' => 'add',
            'ДЗ #12: REST — обновление автомобиля' => 'update',
            'ДЗ #12: REST — удаление автомобиля' => 'delete',
        ];

        if (isset($map[$title])) {
            return $map[$title];
        }

        if (str_contains($title, 'список автомобилей')) {
            return 'list';
        }
        if (str_contains($title, 'добавление автомобилей')) {
            return 'add';
        }
        if (str_contains($title, 'обновление автомобилей')) {
            return 'update';
        }
        if (str_contains($title, 'удаление автомобилей')) {
            return 'delete';
        }

        return '';
    }
}