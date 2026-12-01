<?php

namespace Otus\CrmNotes\Event;

use Bitrix\Main\Event;
use Bitrix\Main\EventResult;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

/**
 * Добавляет вкладку со списком записей (событие crm::onEntityDetailsTabsInitialized).
 */
class CrmTabsHandler
{
    /**
     * Обработчик инициализации вкладок карточки CRM.
     *
     * @param Event $event Событие CRM.
     *
     * @return EventResult|null
     */
    public static function onTabsInit(Event $event): ?EventResult
    {
        if (!Loader::includeModule('crm')) {
            return null;
        }

        $params = $event->getParameters();
        $entityTypeId = (int)($params['entityTypeID'] ?? 0);
        $entityId = (int)($params['entityID'] ?? 0);
        $tabs = $params['tabs'] ?? [];

        if ($entityTypeId <= 0 || $entityId <= 0 || !is_array($tabs)) {
            return null;
        }

        if (!static::canViewEntity($entityTypeId, $entityId)) {
            return null;
        }

        $tabId = 'tab_otus_crmnotes';

        $tabs[] = [
            'id' => $tabId,
            'name' => Loc::getMessage('OTUS_CRMNOTES_TAB_NAME'),
            'loader' => [
                'serviceUrl' => '/local/components/otus/crm.entity.notes/lazyload.ajax.php?site='
                    . SITE_ID
                    . '&'
                    . bitrix_sessid_get(),
                'componentData' => [
                    'template' => '',
                    'params' => [
                        'ENTITY_TYPE_ID' => $entityTypeId,
                        'ENTITY_ID' => $entityId,
                        'TAB_ID' => $tabId,
                    ],
                ],
            ],
        ];

        return new EventResult(EventResult::SUCCESS, ['tabs' => $tabs]);
    }

    /**
     * Проверяет право чтения элемента CRM.
     *
     * @param int $entityTypeId Идентификатор типа сущности.
     * @param int $entityId Идентификатор элемента.
     *
     * @return bool
     */
    private static function canViewEntity(int $entityTypeId, int $entityId): bool
    {
        if (!\CCrmSecurityHelper::IsAuthorized()) {
            return false;
        }

        $userPermissions = \CCrmPerms::GetCurrentUserPermissions();

        return \CCrmAuthorizationHelper::CheckReadPermission($entityTypeId, $entityId, $userPermissions);
    }
}