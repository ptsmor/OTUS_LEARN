<?php

namespace App\Crm\ContactLastCommunication;

use Bitrix\Main\Localization\Loc;

/**
 * Событие onCrmActivityAdd: обновление UF контакта через REST.
 */
class RestActivityHandler
{
    /** Код пользовательского поля контакта (создаётся в CRM, см. ТЗ). */
    public const CONTACT_UF_FIELD = 'UF_CRM_OTUS_LAST_COMM';

    private const CONTACT_ENTITY_TYPE_ID = 3;

    /**
     * @param callable(string, array<string, mixed>): array<string, mixed> $restCaller Вызов REST, например CRest::call
     */
    /** @var callable(string, array<string, mixed>): array<string, mixed> */
    private $restCaller;

    /**
     * @param callable(string, array<string, mixed>): array<string, mixed> $restCaller
     */
    public function __construct(callable $restCaller)
    {
        $this->restCaller = $restCaller;
    }

    /**
     * Обновляет поле контакта по идентификатору дела из события.
     *
     * @param int $activityId ID дела из data.FIELDS.ID
     *
     * @return array<string, mixed> Краткий результат для лога
     */
    public function handleActivityAdded(int $activityId): array
    {
        Loc::loadMessages(__FILE__);

        if ($activityId <= 0) {
            return ['success' => false, 'error' => Loc::getMessage('OTUS_CRM_CONTACT_LAST_COMM_ERROR_EMPTY_ACTIVITY_ID')];
        }

        $activityResponse = ($this->restCaller)('crm.activity.get', ['id' => $activityId]);
        $activity = $activityResponse['result'] ?? null;
        if (!is_array($activity)) {
            return [
                'success' => false,
                'error' => Loc::getMessage('OTUS_CRM_CONTACT_LAST_COMM_ERROR_ACTIVITY_NOT_FOUND'),
                'rest' => $activityResponse,
            ];
        }

        $contactId = $this->resolveContactId($activity);
        if ($contactId === null) {
            return [
                'success' => true,
                'skipped' => true,
                'reason' => Loc::getMessage('OTUS_CRM_CONTACT_LAST_COMM_SKIP_NO_CONTACT'),
                'activityId' => $activityId,
            ];
        }

        $fieldValue = date('d.m.Y H:i:s');
        $updateResponse = ($this->restCaller)('crm.contact.update', [
            'id' => $contactId,
            'fields' => [
                self::CONTACT_UF_FIELD => $fieldValue,
            ],
        ]);

        if (!empty($updateResponse['error'])) {
            return [
                'success' => false,
                'contactId' => $contactId,
                'fields' => [self::CONTACT_UF_FIELD => $fieldValue],
                'rest' => $updateResponse,
            ];
        }

        return [
            'success' => true,
            'contactId' => $contactId,
            'activityId' => $activityId,
            'value' => $fieldValue,
        ];
    }

    /**
     * ID контакта из ответа crm.activity.get (привязки, владелец, коммуникации).
     *
     * @param array<string, mixed> $activity
     */
    private function resolveContactId(array $activity): ?int
    {
        $bindings = $activity['BINDINGS'] ?? [];
        if (is_array($bindings)) {
            foreach ($bindings as $binding) {
                if (!is_array($binding)) {
                    continue;
                }
                $typeId = (int) ($binding['ENTITY_TYPE_ID'] ?? 0);
                $entityId = (int) ($binding['ENTITY_ID'] ?? 0);
                if ($typeId === self::CONTACT_ENTITY_TYPE_ID && $entityId > 0) {
                    return $entityId;
                }
            }
        }

        $ownerTypeId = (int) ($activity['OWNER_TYPE_ID'] ?? 0);
        $ownerId = (int) ($activity['OWNER_ID'] ?? 0);
        if ($ownerTypeId === self::CONTACT_ENTITY_TYPE_ID && $ownerId > 0) {
            return $ownerId;
        }

        $communications = $activity['COMMUNICATIONS'] ?? [];
        if (is_array($communications)) {
            foreach ($communications as $communication) {
                if (!is_array($communication)) {
                    continue;
                }
                $typeId = (int) ($communication['ENTITY_TYPE_ID'] ?? 0);
                $entityId = (int) ($communication['ENTITY_ID'] ?? 0);
                if ($typeId === self::CONTACT_ENTITY_TYPE_ID && $entityId > 0) {
                    return $entityId;
                }
            }
        }

        return null;
    }
}