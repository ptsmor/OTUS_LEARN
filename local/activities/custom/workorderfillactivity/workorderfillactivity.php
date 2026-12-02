<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use App\Bizproc\Crm\CompanyByInnService;
use App\Bizproc\Lists\ListDocumentHelper;
use App\Bizproc\WorkOrder\WorkOrderProcessService;
use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Bizproc\Activity\PropertiesDialog;
use Bitrix\Bizproc\FieldType;
use Bitrix\Main\Error;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

/**
 * Активити БП: записывает заказчика в элемент списка и создаёт сделку.
 */
class CBPWorkOrderFillActivity extends BaseActivity
{
    protected static $requiredModules = ['crm', 'iblock', 'lists'];

    /**
     * @param string $name Код активити в шаблоне
     */
    public function __construct($name)
    {
        parent::__construct($name);

        $this->arProperties = [
            'CompanyId' => '',
            'DealId' => null,
            'ElementId' => null,
        ];

        $this->SetPropertiesTypes([
            'DealId' => ['Type' => FieldType::INT],
            'ElementId' => ['Type' => FieldType::INT],
        ]);
    }

    /**
     * @return string
     */
    protected static function getFileName(): string
    {
        return __FILE__;
    }

    /**
     * @return ErrorCollection
     */
    protected function internalExecute(): ErrorCollection
    {
        $errors = parent::internalExecute();

        try {
            $rootActivity = $this->GetRootActivity();
            $documentId = $rootActivity->GetDocumentId();
            $documentType = $rootActivity->GetDocumentType();
            $companyId = (int) $this->CompanyId;
            if ($companyId <= 0) {
                $inn = ListDocumentHelper::resolveInn($documentId, $documentType, '');
                if ($inn !== '') {
                    $resolved = (new CompanyByInnService())->resolveCompanyId($inn, true, 0);
                    $companyId = (int) $resolved['companyId'];
                }
            }

            $service = new WorkOrderProcessService();
            $result = $service->bindCompanyAndCreateDeal($documentId, $documentType, $companyId);

            $this->preparedProperties['DealId'] = $result['dealId'];
            $this->preparedProperties['ElementId'] = $result['elementId'];
            $this->log(
                Loc::getMessage(
                    'WORKORDERFILL_ACTIVITY_LOG_SUCCESS',
                    [
                        '#DEAL#' => $result['dealId'],
                        '#ELEMENT#' => $result['elementId'],
                    ]
                )
            );
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            $errors->setError(new Error($message));
            $this->log(Loc::getMessage('WORKORDERFILL_ACTIVITY_LOG_ERROR', ['#ERROR#' => $message]));
        }

        return $errors;
    }

    /**
     * @param PropertiesDialog|null $dialog
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getPropertiesDialogMap(?PropertiesDialog $dialog = null): array
    {
        return [
            'CompanyId' => [
                'Name' => Loc::getMessage('WORKORDERFILL_ACTIVITY_FIELD_COMPANY_ID'),
                'FieldName' => 'company_id',
                'Type' => FieldType::INT,
                'Required' => true,
            ],
        ];
    }
}