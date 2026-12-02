<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use App\Bizproc\Crm\CompanyByInnService;
use App\Bizproc\Lists\ListDocumentHelper;
use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Bizproc\Activity\PropertiesDialog;
use Bitrix\Bizproc\FieldType;
use Bitrix\Main\Error;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

/**
 * Активити БП: по ИНН находит или создаёт компанию в CRM.
 */
class CBPCompanyByInnActivity extends BaseActivity
{
    protected static $requiredModules = ['crm'];

    /**
     * @param string $name Код активити в шаблоне
     */
    public function __construct($name)
    {
        parent::__construct($name);

        $this->arProperties = [
            'Inn' => '',
            'CreateIfNotExists' => 'Y',
            'AssignedUserId' => 0,
            'CompanyId' => null,
            'CompanyTitle' => null,
            'Created' => null,
        ];

        $this->SetPropertiesTypes([
            'CompanyId' => ['Type' => FieldType::INT],
            'CompanyTitle' => ['Type' => FieldType::STRING],
            'Created' => ['Type' => FieldType::BOOL],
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
            $inn = ListDocumentHelper::resolveInn(
                $rootActivity->GetDocumentId(),
                $rootActivity->GetDocumentType(),
                (string) $this->Inn
            );
            if ($inn === '') {
                throw new \RuntimeException(
                    Loc::getMessage('COMPANYBYINN_ACTIVITY_ERROR_INN_EMPTY')
                );
            }

            $service = new CompanyByInnService();
            $create = ($this->CreateIfNotExists === 'Y' || $this->CreateIfNotExists === true);
            $assignedId = (int) $this->AssignedUserId;
            $result = $service->resolveCompanyId($inn, $create, $assignedId);

            $this->preparedProperties['CompanyId'] = $result['companyId'];
            $this->preparedProperties['CompanyTitle'] = $result['companyTitle'];
            $this->preparedProperties['Created'] = $result['created'] ? 'Y' : 'N';
            $this->log(
                Loc::getMessage(
                    'COMPANYBYINN_ACTIVITY_LOG_SUCCESS',
                    [
                        '#INN#' => $inn,
                        '#ID#' => $result['companyId'],
                    ]
                )
            );
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            $errors->setError(new Error($message));
            $this->log(Loc::getMessage('COMPANYBYINN_ACTIVITY_LOG_ERROR', ['#ERROR#' => $message]));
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
            'Inn' => [
                'Name' => Loc::getMessage('COMPANYBYINN_ACTIVITY_FIELD_INN'),
                'FieldName' => 'inn',
                'Type' => FieldType::STRING,
                'Required' => true,
            ],
            'CreateIfNotExists' => [
                'Name' => Loc::getMessage('COMPANYBYINN_ACTIVITY_FIELD_CREATE'),
                'FieldName' => 'create_if_not_exists',
                'Type' => FieldType::BOOL,
                'Required' => false,
                'Default' => 'Y',
            ],
            'AssignedUserId' => [
                'Name' => Loc::getMessage('COMPANYBYINN_ACTIVITY_FIELD_ASSIGNED'),
                'FieldName' => 'assigned_user_id',
                'Type' => FieldType::INT,
                'Required' => false,
            ],
        ];
    }
}