<?php

namespace App\Application;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * Идентификатор списка «Заявки» (applications).
 */
class ApplicationIblockService
{
    public const IBLOCK_CODE = 'applications';

    public const IBLOCK_TYPE = 'lists';

    public const PROP_DEAL = 'DEAL';

    public const PROP_SUM = 'SUM';

    public const PROP_ASSIGNED = 'ASSIGNED';

    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/otus/homework10/';

    /**
     * Возвращает ID инфоблока заявок или 0, если список не найден.
     *
     * @return int
     */
    public function getIblockId(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }

        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, 'applications_iblock_id', self::CACHE_DIR)) {
            $vars = $cache->getVars();

            return (int) ($vars['ID'] ?? 0);
        }

        if (!$cache->startDataCache()) {
            return 0;
        }

        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => self::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => self::IBLOCK_TYPE,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $id = (int) ($row['ID'] ?? 0);
        if ($id > 0) {
            $cache->endDataCache(['ID' => $id]);
        } else {
            $cache->abortDataCache();
        }

        return $id;
    }

    /**
     * Проверяет, что элемент относится к списку заявок.
     *
     * @param int $iblockId ID инфоблока элемента
     *
     * @return bool
     */
    public function isApplicationsIblock(int $iblockId): bool
    {
        $expected = $this->getIblockId();

        return $expected > 0 && $iblockId === $expected;
    }
}