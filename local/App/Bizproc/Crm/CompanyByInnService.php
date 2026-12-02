<?php

namespace App\Bizproc\Crm;

use App\Integration\Dadata\DadataClient;
use Bitrix\Crm\RequisiteTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use CCrmCompany;
use CCrmOwnerType;

/**
 * Поиск компании в CRM по ИНН и создание на основе ответа DaData.
 */
class CompanyByInnService
{
    private string $lastRequisiteError = '';
    /**
     * Возвращает ID компании в CRM: существующей или созданной по данным DaData.
     *
     * @param string $inn ИНН заказчика
     * @param bool $createIfNotExists Создавать компанию, если не найдена в CRM
     * @param int $assignedById Ответственный (пользователь)
     *
     * @return array{companyId: int, companyTitle: string, created: bool}
     */
    public function resolveCompanyId(string $inn, bool $createIfNotExists = true, int $assignedById = 0): array
    {
        Loc::loadMessages(__FILE__);

        $inn = preg_replace('/\D+/', '', $inn) ?? '';
        if ($inn === '') {
            throw new \InvalidArgumentException(Loc::getMessage('OTUS_COMPANY_BY_INN_EMPTY'));
        }

        if (!Loader::includeModule('crm')) {
            throw new \RuntimeException(Loc::getMessage('OTUS_COMPANY_BY_INN_CRM_MODULE'));
        }

        $existingId = $this->findCompanyIdByInn($inn);
        if ($existingId > 0) {
            $this->syncRequisitesForExistingCompany($existingId, $inn);
            $title = $this->getCompanyTitle($existingId);

            return [
                'companyId' => $existingId,
                'companyTitle' => $title,
                'created' => false,
            ];
        }

        if (!$createIfNotExists) {
            throw new \RuntimeException(Loc::getMessage('OTUS_COMPANY_BY_INN_NOT_FOUND'));
        }

        $party = $this->fetchPartyFromDadata($inn);
        $titleFromDaData = trim((string) ($party['value'] ?? ''));
        if ($titleFromDaData !== '') {
            $existingByTitle = $this->findCompanyIdByTitle($titleFromDaData);
            if ($existingByTitle > 0) {
                $partyData = is_array($party['data'] ?? null) ? $party['data'] : [];
                $this->safeEnsureCompanyRequisites($existingByTitle, $partyData);

                return [
                    'companyId' => $existingByTitle,
                    'companyTitle' => $titleFromDaData,
                    'created' => false,
                ];
            }
        }

        $companyId = $this->createCompanyFromParty($party, $assignedById);

        return [
            'companyId' => $companyId,
            'companyTitle' => (string) ($party['value'] ?? ''),
            'created' => true,
        ];
    }

    /**
     * @param string $title Название компании
     *
     * @return int
     */
    public function findCompanyIdByTitle(string $title): int
    {
        $title = trim($title);
        if ($title === '') {
            return 0;
        }

        $row = CCrmCompany::GetListEx(
            ['ID' => 'DESC'],
            [
                '=TITLE' => $title,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['ID', 'TITLE']
        )->Fetch();

        return $row ? (int) $row['ID'] : 0;
    }

    /**
     * @param string $inn ИНН
     *
     * @return int ID компании или 0
     */
    public function findCompanyIdByInn(string $inn): int
    {
        $inn = preg_replace('/\D+/', '', $inn) ?? '';
        if ($inn === '') {
            return 0;
        }

        $row = RequisiteTable::getList([
            'filter' => [
                '=RQ_INN' => $inn,
                '=ENTITY_TYPE_ID' => CCrmOwnerType::Company,
            ],
            'select' => ['ENTITY_ID'],
            'limit' => 1,
        ])->fetch();

        return $row ? (int) $row['ENTITY_ID'] : 0;
    }

    /**
     * @param string $inn ИНН
     *
     * @return array<string, mixed>
     */
    private function fetchPartyFromDadata(string $inn): array
    {
        Loc::loadMessages(__FILE__);

        $dadata = DadataClient::create();
        $dadata->init();
        try {
            $response = $dadata->findById('party', ['query' => $inn]);
        } finally {
            $dadata->close();
        }

        $suggestion = $response['suggestions'][0] ?? null;
        if (!is_array($suggestion)) {
            throw new \RuntimeException(Loc::getMessage('OTUS_COMPANY_BY_INN_DADATA_EMPTY'));
        }

        return $suggestion;
    }

    /**
     * @param array<string, mixed> $suggestion Элемент suggestions DaData
     * @param int $assignedById Ответственный
     *
     * @return int ID созданной компании
     */
    private function createCompanyFromParty(array $suggestion, int $assignedById): int
    {
        global $USER;

        $data = is_array($suggestion['data'] ?? null) ? $suggestion['data'] : [];
        $title = trim((string) ($suggestion['value'] ?? ''));
        if ($title === '') {
            $title = Loc::getMessage('OTUS_COMPANY_BY_INN_DEFAULT_TITLE');
        }

        if ($assignedById <= 0 && is_object($USER)) {
            $assignedById = (int) $USER->GetID();
        }
        if ($assignedById <= 0) {
            $assignedById = 1;
        }

        $fields = [
            'TITLE' => $title,
            'OPENED' => 'Y',
            'COMPANY_TYPE' => 'CUSTOMER',
            'ASSIGNED_BY_ID' => $assignedById,
        ];

        $phone = $this->extractPhone($data);
        if ($phone !== '') {
            $fields['FM']['PHONE'] = [
                'n0' => [
                    'VALUE_TYPE' => 'WORK',
                    'VALUE' => $phone,
                ],
            ];
        }

        $email = $this->extractEmail($data);
        if ($email !== '') {
            $fields['FM']['EMAIL'] = [
                'n0' => [
                    'VALUE_TYPE' => 'WORK',
                    'VALUE' => $email,
                ],
            ];
        }

        $company = new CCrmCompany(false);
        $companyId = (int) $company->Add($fields);
        if ($companyId <= 0) {
            throw new \RuntimeException($company->LAST_ERROR ?: Loc::getMessage('OTUS_COMPANY_BY_INN_CREATE_ERROR'));
        }

        $this->safeEnsureCompanyRequisites($companyId, $data);

        return $companyId;
    }

    /**
     *
     * @param array<string, mixed> $data
     */
    private function safeEnsureCompanyRequisites(int $companyId, array $data): void
    {
        try {
            $this->ensureCompanyRequisites($companyId, $data);
        } catch (\Throwable) {
        }
    }

    /**
     * Компания уже в CRM: назначить реквизит по умолчанию (колонки списка) или дописать из DaData.
     */
    private function syncRequisitesForExistingCompany(int $companyId, string $inn): void
    {
        try {
            $party = $this->fetchPartyFromDadata($inn);
            $data = is_array($party['data'] ?? null) ? $party['data'] : [];
            $this->ensureCompanyRequisites($companyId, $data);
        } catch (\Throwable) {
        }
    }

    /**
     * Добавляет реквизиты организации (ИНН, КПП, ОГРН) если их ещё нет — иначе поиск по ИНН не работает.
     *
     * @param array<string, mixed> $data Блок data из DaData
     */
    private function ensureCompanyRequisites(int $companyId, array $data): void
    {
        $inn = preg_replace('/\D+/', '', (string) ($data['inn'] ?? '')) ?? '';
        if ($inn === '' || $companyId <= 0) {
            return;
        }

        $existing = $this->findRequisiteRowByCompanyAndInn($companyId, $inn);
        if ($existing !== null) {
            $requisiteId = (int) ($existing['ID'] ?? 0);
            $presetId = (int) ($existing['PRESET_ID'] ?? 0);
            if ($requisiteId > 0 && $presetId > 0) {
                $this->assignDefaultCompanyRequisite($companyId, $requisiteId);

                return;
            }
            if ($requisiteId > 0 && $presetId <= 0) {
                $this->deleteRequisite($requisiteId);
            }
        }

        $fields = $this->buildRequisiteFieldsForDaData($companyId, $data);
        if ($fields === null) {
            return;
        }

        $requisiteId = $this->tryAddRequisite($fields);
        if ($requisiteId <= 0) {
            return;
        }

        $this->assignDefaultCompanyRequisite($companyId, $requisiteId);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>|null
     */
    private function buildRequisiteFieldsForDaData(int $companyId, array $data): ?array
    {
        $presetId = $this->resolveCompanyPresetId();
        if ($presetId <= 0) {
            return null;
        }

        $allowed = $this->getPresetFieldNames($presetId);
        $nameBlock = is_array($data['name'] ?? null) ? $data['name'] : [];
        $shortName = trim((string) ($nameBlock['short_with_opf'] ?? $nameBlock['full_with_opf'] ?? ''));
        $fullName = trim((string) ($nameBlock['full_with_opf'] ?? ''));
        $inn = preg_replace('/\D+/', '', (string) ($data['inn'] ?? '')) ?? '';
        $kpp = (string) ($data['kpp'] ?? '');
        $ogrn = (string) ($data['ogrn'] ?? '');

        $fields = [
            'ENTITY_TYPE_ID' => CCrmOwnerType::Company,
            'ENTITY_ID' => $companyId,
            'PRESET_ID' => $presetId,
            'NAME' => Loc::getMessage('OTUS_COMPANY_BY_INN_REQUISITE_NAME'),
            'ACTIVE' => 'Y',
            'SORT' => 500,
        ];

        $this->setRequisiteFieldIfAllowed($fields, $allowed, 'RQ_INN', $inn);
        $this->setRequisiteFieldIfAllowed($fields, $allowed, 'RQ_KPP', $kpp);
        $this->setRequisiteFieldIfAllowed($fields, $allowed, 'RQ_OGRN', $ogrn);
        $this->setRequisiteFieldIfAllowed($fields, $allowed, 'RQ_COMPANY_NAME', $shortName);
        $this->setRequisiteFieldIfAllowed($fields, $allowed, 'RQ_COMPANY_FULL_NAME', $fullName);

        return $fields;
    }

    /**
     * @param list<string> $allowed
     */
    private function setRequisiteFieldIfAllowed(
        array &$fields,
        array $allowed,
        string $code,
        string $value
    ): void {
        $value = trim($value);
        if ($value === '') {
            return;
        }
        if ($allowed === [] || in_array($code, $allowed, true)) {
            $fields[$code] = $value;
        }
    }

    /**
     * @return list<string>
     */
    private function getPresetFieldNames(int $presetId): array
    {
        if (!class_exists(\Bitrix\Crm\EntityPreset::class)) {
            return ['RQ_INN', 'RQ_KPP', 'RQ_OGRN', 'RQ_COMPANY_NAME', 'RQ_COMPANY_FULL_NAME'];
        }

        $preset = \Bitrix\Crm\EntityPreset::getSingleInstance();
        $row = $preset->getById($presetId);
        if (!is_array($row)) {
            return [];
        }

        $settings = is_array($row['SETTINGS'] ?? null) ? $row['SETTINGS'] : [];
        $fieldSettings = $preset->settingsGetFields($settings);

        return $preset->extractFieldNames($fieldSettings);
    }

    private function resolveCompanyPresetId(): int
    {
        if (class_exists(\Bitrix\Crm\EntityRequisite::class)
            && method_exists(\Bitrix\Crm\EntityRequisite::class, 'getDefaultPresetId')
        ) {
            $presetId = (int) \Bitrix\Crm\EntityRequisite::getDefaultPresetId(CCrmOwnerType::Company);
            if ($presetId > 0) {
                return $presetId;
            }
        }

        if (class_exists(\Bitrix\Crm\EntityPreset::class)
            && method_exists(\Bitrix\Crm\EntityPreset::class, 'getActiveItemList')
        ) {
            $list = \Bitrix\Crm\EntityPreset::getActiveItemList();
            if (is_array($list)) {
                foreach (array_keys($list) as $presetKey) {
                    $presetId = (int) $presetKey;
                    if ($presetId > 0) {
                        return $presetId;
                    }
                }
            }
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function tryAddRequisite(array $fields): int
    {
        $this->lastRequisiteError = '';

        if (!class_exists(\Bitrix\Crm\EntityRequisite::class)) {
            $this->lastRequisiteError = 'EntityRequisite not available';

            return 0;
        }

        if ((int) ($fields['PRESET_ID'] ?? 0) <= 0) {
            $this->lastRequisiteError = 'PRESET_ID is empty';

            return 0;
        }

        try {
            $requisite = method_exists(\Bitrix\Crm\EntityRequisite::class, 'getSingleInstance')
                ? \Bitrix\Crm\EntityRequisite::getSingleInstance()
                : new \Bitrix\Crm\EntityRequisite();
            $result = $requisite->add($fields, [
                'DISABLE_REQUIRED_USER_FIELDS_CHECK' => true,
                'DISABLE_USER_FIELD_CHECK' => true,
            ]);

            if (is_object($result) && method_exists($result, 'isSuccess')) {
                if ($result->isSuccess()) {
                    return (int) $result->getId();
                }
                if (method_exists($result, 'getErrorMessages')) {
                    $messages = $result->getErrorMessages();
                    if (is_array($messages) && $messages !== []) {
                        $this->lastRequisiteError = implode('; ', array_map('strval', $messages));
                    }
                }

                return 0;
            }

            return is_numeric($result) ? (int) $result : 0;
        } catch (\Throwable $e) {
            $this->lastRequisiteError = $e->getMessage();

            return 0;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRequisiteRowByCompanyAndInn(int $companyId, string $inn): ?array
    {
        $row = RequisiteTable::getList([
            'filter' => [
                '=ENTITY_TYPE_ID' => CCrmOwnerType::Company,
                '=ENTITY_ID' => $companyId,
                '=RQ_INN' => $inn,
            ],
            'limit' => 1,
            'select' => ['ID', 'PRESET_ID', 'RQ_INN'],
        ])->fetch();

        return is_array($row) ? $row : null;
    }

    private function deleteRequisite(int $requisiteId): void
    {
        if ($requisiteId <= 0 || !class_exists(\Bitrix\Crm\EntityRequisite::class)) {
            return;
        }

        try {
            $requisite = method_exists(\Bitrix\Crm\EntityRequisite::class, 'getSingleInstance')
                ? \Bitrix\Crm\EntityRequisite::getSingleInstance()
                : new \Bitrix\Crm\EntityRequisite();
            $requisite->delete($requisiteId);
        } catch (\Throwable) {
        }
    }

    /**
     * Чтобы колонки «Реквизит: ИНН» в списке компаний заполнялись.
     */
    private function assignDefaultCompanyRequisite(int $companyId, int $requisiteId): void
    {
        if ($companyId <= 0 || $requisiteId <= 0) {
            return;
        }

        try {
            if (class_exists(\Bitrix\Crm\EntityRequisite::class)
                && method_exists(\Bitrix\Crm\EntityRequisite::class, 'setDefaultCompanyRequisite')
            ) {
                \Bitrix\Crm\EntityRequisite::setDefaultCompanyRequisite($companyId, $requisiteId);

                return;
            }

            if (class_exists(\Bitrix\Crm\Binding\EntityBinding::class)
                && method_exists(\Bitrix\Crm\Binding\EntityBinding::class, 'setDefaultEntity')
            ) {
                \Bitrix\Crm\Binding\EntityBinding::setDefaultEntity(
                    CCrmOwnerType::Company,
                    $companyId,
                    CCrmOwnerType::Requisite,
                    $requisiteId
                );

                return;
            }

            if (class_exists(\Bitrix\Crm\CompanyTable::class)) {
                \Bitrix\Crm\CompanyTable::update($companyId, ['REQUISITE_ID' => $requisiteId]);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @param array<string, mixed> $data Блок data DaData
     *
     * @return string
     */
    private function extractPhone(array $data): string
    {
        if (!empty($data['phones'][0]['value'])) {
            return (string) $data['phones'][0]['value'];
        }

        return '';
    }

    /**
     * @param array<string, mixed> $data Блок data DaData
     *
     * @return string
     */
    private function extractEmail(array $data): string
    {
        if (!empty($data['emails'][0]['value'])) {
            return (string) $data['emails'][0]['value'];
        }

        return '';
    }

    /**
     * @param int $companyId ID компании
     *
     * @return string
     */
    private function getCompanyTitle(int $companyId): string
    {
        $row = CCrmCompany::GetByID($companyId, false);

        return is_array($row) ? (string) ($row['TITLE'] ?? '') : '';
    }
}