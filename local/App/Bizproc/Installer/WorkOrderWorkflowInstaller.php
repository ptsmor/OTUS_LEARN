<?php

namespace App\Bizproc\Installer;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use CBPWorkflowTemplateLoader;
use CBPDocumentEventType;

/**
 * Установка шаблона БП для списка заказов.
 */
class WorkOrderWorkflowInstaller
{
    public const TEMPLATE_NAME = 'Обработка заказа при создании';

    public const TEMPLATE_SYSTEM_CODE = 'prowork_work_order_create';

    /**
     * @param int $iblockId ID списка (инфоблока)
     *
     * @return int ID шаблона или 0
     */
    public function install(int $iblockId): int
    {
        Loc::loadMessages(__FILE__);

        if ($iblockId <= 0) {
            return 0;
        }

        if (!Loader::includeModule('bizproc')) {
            throw new \RuntimeException(Loc::getMessage('OTUS_WF_INSTALL_BIZPROC'));
        }

        $documentType = [
            'lists',
            'Bitrix\\Lists\\BizprocDocumentLists',
            'iblock_' . $iblockId,
        ];

        $existingId = $this->findTemplateId($documentType);
        if ($existingId > 0) {
            CBPWorkflowTemplateLoader::Delete($existingId);
        }

        $fields = [
            'DOCUMENT_TYPE' => $documentType,
            'AUTO_EXECUTE' => CBPDocumentEventType::Create,
            'NAME' => self::TEMPLATE_NAME,
            'DESCRIPTION' => Loc::getMessage('OTUS_WF_INSTALL_DESCRIPTION'),
            'ACTIVE' => 'Y',
            'IS_SYSTEM' => 'N',
            'SORT' => 10,
            'USER_ID' => 1,
            'MODIFIED' => new \Bitrix\Main\Type\DateTime(),
            'TEMPLATE' => [
                [
                    'Type' => 'SequentialWorkflowActivity',
                    'Name' => 'Template',
                    'Properties' => [
                        'Title' => self::TEMPLATE_NAME,
                    ],
                    'Children' => [
                        [
                            'Type' => 'CompanyByInnActivity',
                            'Name' => 'ACompanyByInn',
                            'Activated' => 'Y',
                            'Properties' => [
                                'Title' => Loc::getMessage('OTUS_WF_STEP_COMPANY'),
                                'Inn' => '{=Document:PROPERTY_CUSTOMER_INN}',
                                'CreateIfNotExists' => 'Y',
                            ],
                        ],
                        [
                            'Type' => 'WorkOrderFillActivity',
                            'Name' => 'AWorkOrderFill',
                            'Activated' => 'Y',
                            'Properties' => [
                                'Title' => Loc::getMessage('OTUS_WF_STEP_DEAL'),
                                'CompanyId' => '{=ACompanyByInn:CompanyId}',
                            ],
                        ],
                    ],
                ],
            ],
            'PARAMETERS' => [],
            'VARIABLES' => [],
            'CONSTANTS' => [],
            'SYSTEM_CODE' => self::TEMPLATE_SYSTEM_CODE,
        ];

        return (int) CBPWorkflowTemplateLoader::Add($fields);
    }

    /**
     * @param array<int, string> $documentType
     *
     * @return int
     */
    private function findTemplateId(array $documentType): int
    {
        $iterator = CBPWorkflowTemplateLoader::GetList(
            [],
            [
                'DOCUMENT_TYPE' => $documentType,
                'SYSTEM_CODE' => self::TEMPLATE_SYSTEM_CODE,
            ],
            false,
            false,
            ['ID']
        );
        $row = $iterator->Fetch();

        return $row ? (int) $row['ID'] : 0;
    }
}