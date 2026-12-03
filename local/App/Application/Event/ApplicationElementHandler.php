<?php

namespace App\Application\Event;

use App\Application\ApplicationIblockService;
use App\Application\Sync\ApplicationSyncService;

/**
 * События элемента списка «Заявки» → обновление связанной сделки.
 */
class ApplicationElementHandler
{
    /**
     * После создания заявки переносит сумму и ответственного в сделку.
     *
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public static function onAfterElementAdd(array &$arFields): void
    {
        self::handleAfterSave($arFields);
    }

    /**

     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public static function onBeforeElementUpdate(array &$arFields): void
    {
        if (ApplicationSyncService::isPushingToApplication()) {
            return;
        }

        $iblockId = (int) ($arFields['IBLOCK_ID'] ?? 0);
        if ($iblockId <= 0) {
            return;
        }

        $registry = new ApplicationIblockService();
        if (!$registry->isApplicationsIblock($iblockId)) {
            return;
        }

        (new ApplicationSyncService($registry))->pushElementToDealOnBeforeUpdate($arFields);
    }

    /**
     * После сохранения заявки (дублирует логику, если в OnBefore не было PROPERTY_VALUES).
     *
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    public static function onAfterElementUpdate(array &$arFields): void
    {
        self::handleAfterSave($arFields);
    }

    /**
     * @param array<string, mixed> $arFields Поля элемента
     *
     * @return void
     */
    private static function handleAfterSave(array $arFields): void
    {
        if (ApplicationSyncService::isPushingToApplication()) {
            return;
        }

        $iblockId = (int) ($arFields['IBLOCK_ID'] ?? 0);
        $elementId = (int) ($arFields['ID'] ?? 0);
        if ($elementId <= 0 || $iblockId <= 0) {
            return;
        }

        $registry = new ApplicationIblockService();
        if (!$registry->isApplicationsIblock($iblockId)) {
            return;
        }

        (new ApplicationSyncService($registry))->pushElementToDeal($elementId);
    }
}