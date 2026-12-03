<?php

namespace App\Application\Event;

use App\Application\Sync\ApplicationSyncService;

/**
 * События сделки CRM → обновление полей в списке «Заявки».
 */
class DealSyncHandler
{
    /**
     * Перед сохранением сделки обновляет связанные заявки.
     *
     * @param array<string, mixed> $arFields Поля сделки
     *
     * @return void
     */
    public static function onBeforeDealUpdate(array &$arFields): void
    {
        if (ApplicationSyncService::isPushingToDeal()) {
            return;
        }

        $dealId = (int) ($arFields['ID'] ?? 0);
        if ($dealId <= 0) {
            return;
        }

        (new ApplicationSyncService())->pushDealToElementsOnBeforeUpdate($arFields);
    }
}