<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UI\PageNavigation;
use Otus\CrmNotes\EntityNoteTable;

Loc::loadMessages(__FILE__);

/**
 * Компонент: грид записей из таблицы otus_crm_entity_note для элемента CRM.
 */
class OtusCrmEntityNotesComponent extends CBitrixComponent
{
    /**
     * Нормализует параметры компонента.
     *
     * @param array<string, mixed> $arParams Входные параметры.
     *
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['ENTITY_TYPE_ID'] = (int)($arParams['ENTITY_TYPE_ID'] ?? 0);
        $arParams['ENTITY_ID'] = (int)($arParams['ENTITY_ID'] ?? 0);
        $arParams['PAGE_SIZE'] = max(1, min(100, (int)($arParams['PAGE_SIZE'] ?? 20)));

        return $arParams;
    }

    /**
     * Точка входа компонента.
     *
     * @return void
     */
    public function executeComponent(): void
    {
        if (!Loader::includeModule('otus.crmnotes')) {
            ShowError(Loc::getMessage('OTUS_CRMNOTES_MODULE_REQUIRED'));

            return;
        }

        if (!Loader::includeModule('crm')) {
            ShowError(Loc::getMessage('OTUS_CRMNOTES_CRM_REQUIRED'));

            return;
        }

        $entityTypeId = (int)$this->arParams['ENTITY_TYPE_ID'];
        $entityId = (int)$this->arParams['ENTITY_ID'];

        if ($entityTypeId <= 0 || $entityId <= 0) {
            ShowError(Loc::getMessage('OTUS_CRMNOTES_BAD_ENTITY'));

            return;
        }

        $userPermissions = \CCrmPerms::GetCurrentUserPermissions();
        if (!\CCrmAuthorizationHelper::CheckReadPermission($entityTypeId, $entityId, $userPermissions)) {
            ShowError(Loc::getMessage('OTUS_CRMNOTES_ACCESS_DENIED'));

            return;
        }

        $gridId = $this->buildGridId($entityTypeId, $entityId);
        $filter = [
            '=ENTITY_TYPE_ID' => $entityTypeId,
            '=ENTITY_ID' => $entityId,
        ];

        $nav = $this->buildNavigation($gridId);
        $sort = $this->buildSort($gridId);

        $totalCount = (int)EntityNoteTable::getCount($filter);
        $nav->setRecordCount($totalCount);

        $rows = $this->fetchRows($filter, $sort, $nav);

        $this->arResult['GRID_ID'] = $gridId;
        $this->arResult['COLUMNS'] = $this->getGridColumns();
        $this->arResult['ROWS'] = $rows;
        $this->arResult['NAV_OBJECT'] = $nav;
        $this->arResult['TOTAL_COUNT'] = $totalCount;

        $this->includeComponentTemplate();
    }

    /**
     * Формирует уникальный идентификатор грида для пары сущность+элемент.
     *
     * @param int $entityTypeId Тип CRM.
     * @param int $entityId ID элемента.
     *
     * @return string
     */
    private function buildGridId(int $entityTypeId, int $entityId): string
    {
        return 'otus_crmnotes_' . $entityTypeId . '_' . $entityId;
    }

    /**
     * Создаёт объект постраничной навигации.
     *
     * @param string $gridId Идентификатор грида.
     *
     * @return PageNavigation
     */
    private function buildNavigation(string $gridId): PageNavigation
    {
        $nav = new PageNavigation($gridId);
        $nav->allowAllRecords(false)
            ->setPageSize((int)$this->arParams['PAGE_SIZE'])
            ->initFromUri();

        return $nav;
    }

    /**
     * Читает параметры сортировки из настроек грида.
     *
     * @param string $gridId Идентификатор грида.
     *
     * @return array<string, string>
     */
    private function buildSort(string $gridId): array
    {
        $gridOptions = new GridOptions($gridId);
        $sorting = $gridOptions->getSorting([
            'sort' => ['ID' => 'DESC'],
            'vars' => ['by' => 'by', 'order' => 'order'],
        ]);

        $sort = [];
        foreach ($sorting['sort'] as $field => $order) {
            $allowed = ['ID', 'TITLE', 'DATE_CREATE'];
            if (in_array($field, $allowed, true)) {
                $sort[$field] = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
            }
        }

        if ($sort === []) {
            $sort = ['ID' => 'DESC'];
        }

        return $sort;
    }

    /**
     * Описание колонок main.ui.grid.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getGridColumns(): array
    {
        Loc::loadMessages(__DIR__ . '/templates/.default/template.php');

        return [
            [
                'id' => 'ID',
                'name' => Loc::getMessage('OTUS_CRMNOTES_GRID_COL_ID'),
                'sort' => 'ID',
                'default' => true,
            ],
            [
                'id' => 'TITLE',
                'name' => Loc::getMessage('OTUS_CRMNOTES_GRID_COL_TITLE'),
                'sort' => 'TITLE',
                'default' => true,
            ],
            [
                'id' => 'COMMENT',
                'name' => Loc::getMessage('OTUS_CRMNOTES_GRID_COL_COMMENT'),
                'default' => true,
            ],
            [
                'id' => 'DATE_CREATE',
                'name' => Loc::getMessage('OTUS_CRMNOTES_GRID_COL_DATE'),
                'sort' => 'DATE_CREATE',
                'default' => true,
            ],
        ];
    }

    /**
     * Выбирает строки для грида.
     *
     * @param array<string, mixed> $filter Фильтр ORM.
     * @param array<string, string> $sort Сортировка.
     * @param PageNavigation $nav Навигация.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchRows(array $filter, array $sort, PageNavigation $nav): array
    {
        $result = EntityNoteTable::getList([
            'select' => ['ID', 'TITLE', 'COMMENT', 'DATE_CREATE'],
            'filter' => $filter,
            'order' => $sort,
            'limit' => $nav->getLimit(),
            'offset' => $nav->getOffset(),
        ]);

        $rows = [];
        while ($row = $result->fetch()) {
            $dateCreate = $row['DATE_CREATE'];
            if ($dateCreate instanceof DateTime) {
                $dateCreate = $dateCreate->toString();
            }

            $rows[] = [
                'id' => (int)$row['ID'],
                'data' => [
                    'ID' => (int)$row['ID'],
                    'TITLE' => (string)$row['TITLE'],
                    'COMMENT' => (string)($row['COMMENT'] ?? ''),
                    'DATE_CREATE' => (string)$dateCreate,
                ],
            ];
        }

        return $rows;
    }
}