<?php

namespace App\Bizproc\WorkOrder;

use App\Bizproc\Lists\ListDocumentHelper;
use Bitrix\Crm\Category\DealCategory;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use CCrmDeal;
use CCrmStatus;
use CIBlockElement;

/**
 * Обновление элемента списка заказов и создание сделки в CRM.
 */
class WorkOrderProcessService
{
    public const PROP_INN = 'CUSTOMER_INN';

    public const PROP_CUSTOMER = 'CUSTOMER';

    public const PROP_SUM = 'SUM';

    public const PROP_WORK_TYPE = 'WORK_TYPE';

    /**
     * Записывает ID компании в свойство «Заказчик» и создаёт сделку.
     *
     * @param array<int|string, mixed> $documentId Идентификатор документа БП
     * @param array<int, string> $documentType Тип документа БП
     * @param int $companyId ID компании CRM
     *
     * @return array{dealId: int, elementId: int}
     */
    public function bindCompanyAndCreateDeal(array $documentId, array $documentType, int $companyId): array
    {
        Loc::loadMessages(__FILE__);

        if ($companyId <= 0) {
            throw new \InvalidArgumentException(Loc::getMessage('OTUS_WORK_ORDER_COMPANY_EMPTY'));
        }

        if (!Loader::includeModule('crm') || !Loader::includeModule('iblock')) {
            throw new \RuntimeException(Loc::getMessage('OTUS_WORK_ORDER_MODULES'));
        }

        [$iblockId, $elementId] = ListDocumentHelper::parseListDocumentId($documentId, $documentType);
        $element = $this->loadElement($iblockId, $elementId);

        $this->updateCustomerProperty($iblockId, $elementId, $companyId);

        $sum = $this->getPropertyValue($element, self::PROP_SUM);
        $workType = $this->getPropertyValue($element, self::PROP_WORK_TYPE);
        $dealId = $this->createDeal($companyId, (string) ($element['NAME'] ?? ''), $sum, $workType);

        return [
            'dealId' => $dealId,
            'elementId' => $elementId,
        ];
    }

    /**
     * @param int $iblockId ID инфоблока
     * @param int $elementId ID элемента
     *
     * @return array<string, mixed>
     */
    private function loadElement(int $iblockId, int $elementId): array
    {
        $iterator = CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'ID' => $elementId],
            false,
            false,
            ['ID', 'IBLOCK_ID', 'NAME', 'PROPERTY_*']
        );
        $element = $iterator->GetNextElement();
        if (!$element) {
            throw new \RuntimeException(Loc::getMessage('OTUS_WORK_ORDER_ELEMENT_NOT_FOUND'));
        }

        return $element->GetFields() + ['PROPERTIES' => $element->GetProperties()];
    }

    /**
     * @param array<string, mixed> $element Поля элемента
     * @param string $code Код свойства
     *
     * @return string
     */
    private function getPropertyValue(array $element, string $code): string
    {
        $properties = $element['PROPERTIES'] ?? [];
        if (!is_array($properties) || !isset($properties[$code])) {
            $printKey = 'PROPERTY_' . $code . '_VALUE';

            return (string) ($element[$printKey] ?? '');
        }

        $property = $properties[$code];
        $value = $property['VALUE'] ?? '';
        if (is_array($value)) {
            $value = reset($value);
        }

        return (string) $value;
    }

    /**
     * @param int $iblockId ID инфоблока
     * @param int $elementId ID элемента
     * @param int $companyId ID компании
     *
     * @return void
     */
    private function updateCustomerProperty(int $iblockId, int $elementId, int $companyId): void
    {
        CIBlockElement::SetPropertyValuesEx(
            $elementId,
            $iblockId,
            [self::PROP_CUSTOMER => (string) $companyId]
        );
    }

    /**
     * @param int $companyId ID компании
     * @param string $elementName Название элемента списка
     * @param string $sum Сумма
     * @param string $workType Вид работ
     *
     * @return int ID сделки
     */
    private function createDeal(int $companyId, string $elementName, string $sum, string $workType): int
    {
        global $USER;

        $assignedId = is_object($USER) ? (int) $USER->GetID() : 1;
        if ($assignedId <= 0) {
            $assignedId = 1;
        }

        $opportunity = (float) str_replace([' ', ','], ['', '.'], $sum);

        $baseFields = [
            'TITLE' => Loc::getMessage('OTUS_WORK_ORDER_DEAL_TITLE', ['#NAME#' => $elementName]),
            'COMPANY_ID' => $companyId,
            'OPPORTUNITY' => $opportunity > 0 ? $opportunity : 0,
            'CURRENCY_ID' => 'RUB',
            'ASSIGNED_BY_ID' => $assignedId,
            'OPENED' => 'Y',
            'COMMENTS' => Loc::getMessage('OTUS_WORK_ORDER_DEAL_COMMENT', [
                '#WORK_TYPE#' => $workType,
                '#NAME#' => $elementName,
            ]),
        ];

        $sourceId = $this->resolveSourceId();
        if ($sourceId !== '') {
            $baseFields['SOURCE_ID'] = $sourceId;
        }

        $deal = new CCrmDeal(false);
        $lastError = '';
        foreach ($this->buildDealFieldVariants($baseFields) as $fields) {
            $dealId = (int) $deal->Add($fields, true, ['DISABLE_USER_FIELD_CHECK' => true]);
            if ($dealId > 0) {
                return $dealId;
            }
            $lastError = (string) $deal->LAST_ERROR;
        }

        [$dealId, $factoryError] = $this->createDealViaFactory($baseFields);
        if ($dealId > 0) {
            return $dealId;
        }
        if ($factoryError !== '') {
            $lastError = $lastError !== '' ? $lastError . ' | ' . $factoryError : $factoryError;
        }

        throw new \RuntimeException(
            $lastError !== ''
                ? $lastError
                : Loc::getMessage('OTUS_WORK_ORDER_DEAL_ERROR')
        );
    }

    /**
     * Создание сделки через D7 (если классический Add не сработал).
     *
     * @param array<string, mixed> $baseFields
     */
    /**
     * @param array<string, mixed> $baseFields
     *
     * @return array{0: int, 1: string} [dealId, lastError]
     */
    private function createDealViaFactory(array $baseFields): array
    {
        if (!class_exists(\Bitrix\Crm\Service\Container::class)) {
            return [0, ''];
        }

        $container = \Bitrix\Crm\Service\Container::getInstance();
        $factory = $container->getFactory(\CCrmOwnerType::Deal);
        if (!$factory) {
            return [0, ''];
        }

        $lastError = '';
        foreach ($this->buildDealFieldVariants($baseFields) as $fields) {
            $item = $factory->createItem($fields);
            $operation = $factory->getAddOperation($item);
            $result = $operation->launch();
            if ($result->isSuccess()) {
                return [(int) $item->getId(), ''];
            }
            foreach ($result->getErrorMessages() as $message) {
                $lastError = (string) $message;
            }
        }

        return [0, $lastError];
    }

    /**
     * Варианты CATEGORY_ID / STAGE_ID
     *
     * @param array<string, mixed> $baseFields
     *
     * @return list<array<string, mixed>>
     */
    private function buildDealFieldVariants(array $baseFields): array
    {
        $variants = [];
        $categoryIds = $this->resolveDealCategoryIds();

        foreach ($categoryIds as $categoryId) {
            $stageId = $this->resolveInitialStageId($categoryId);
            $categoryBases = [$baseFields, $this->stripOptionalDealFields($baseFields)];

            foreach ($categoryBases as $fields) {
                if ($categoryId > 0) {
                    $fields['CATEGORY_ID'] = $categoryId;
                }

                if ($stageId !== '') {
                    $withStage = $fields;
                    $withStage['STAGE_ID'] = $stageId;
                    $variants[] = $withStage;
                }

                $variants[] = $fields;
            }
        }

        return $variants;
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function stripOptionalDealFields(array $fields): array
    {
        unset($fields['SOURCE_ID'], $fields['COMMENTS']);

        return $fields;
    }

    private function resolveSourceId(): string
    {
        foreach (['SELF', 'CALL', 'WEB', 'OTHER', 'RC_GENERATOR'] as $candidate) {
            if ($this->crmSourceExists($candidate)) {
                return $candidate;
            }
        }

        $row = CCrmStatus::GetList(
            ['SORT' => 'ASC'],
            ['ENTITY_ID' => 'SOURCE', 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['nTopCount' => 1],
            ['STATUS_ID']
        )->Fetch();

        return $row ? (string) ($row['STATUS_ID'] ?? '') : '';
    }

    private function crmSourceExists(string $sourceId): bool
    {
        $row = CCrmStatus::GetList(
            [],
            [
                'ENTITY_ID' => 'SOURCE',
                'STATUS_ID' => $sourceId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['STATUS_ID']
        )->Fetch();

        return (bool) $row;
    }

    /**
     * @return list<int>
     */
    private function resolveDealCategoryIds(): array
    {
        $fromOption = (int) Option::get('prowork.bizproc', 'deal_category_id', '');
        if ($fromOption >= 0 && Option::get('prowork.bizproc', 'deal_category_id', '') !== '') {
            return [$fromOption];
        }

        $ids = [];
        if (class_exists(DealCategory::class)) {
            $defaultId = (int) DealCategory::getDefaultCategoryID();
            if ($defaultId >= 0) {
                $ids[] = $defaultId;
            }

            if (method_exists(DealCategory::class, 'getAll')) {
                $categories = DealCategory::getAll(true);
                if (is_array($categories)) {
                    foreach ($categories as $category) {
                        if (!is_object($category) || !method_exists($category, 'getId')) {
                            continue;
                        }
                        $ids[] = (int) $category->getId();
                    }
                }
            }
        }

        if ($ids === []) {
            $ids = [0];
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param int $categoryId Направление сделки
     */
    private function resolveInitialStageId(int $categoryId): string
    {
        $entityIds = $categoryId > 0
            ? ['DEAL_STAGE_' . $categoryId]
            : ['DEAL_STAGE', 'DEAL_STAGE_0'];

        foreach ($entityIds as $entityId) {
            $statuses = CCrmStatus::GetStatusList($entityId);
            if (!is_array($statuses) || $statuses === []) {
                continue;
            }

            $sorted = $this->sortStagesByCrmOrder($entityId, array_keys($statuses));
            foreach ($sorted as $statusId) {
                if (is_string($statusId) && $statusId !== '') {
                    return $statusId;
                }
            }
        }

        return '';
    }

    /**
     * Первая стадия воронки по SORT.
     *
     * @param string $entityId Справочник стадий CRM
     * @param list<int|string> $statusIds Коды стадий
     *
     * @return list<string>
     */
    private function sortStagesByCrmOrder(string $entityId, array $statusIds): array
    {
        $rows = [];
        $res = CCrmStatus::GetList(
            ['SORT' => 'ASC'],
            ['ENTITY_ID' => $entityId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['STATUS_ID', 'SORT']
        );
        while ($row = $res->Fetch()) {
            $id = (string) ($row['STATUS_ID'] ?? '');
            if ($id !== '' && in_array($id, $statusIds, true)) {
                $rows[] = $id;
            }
        }

        if ($rows !== []) {
            return $rows;
        }

        return array_map(static fn ($id) => (string) $id, $statusIds);
    }
}