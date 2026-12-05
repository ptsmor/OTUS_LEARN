<?php

namespace App\Autoservice\Rest;

use Bitrix\Crm\ContactTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Otus\Autoservice\Service\HighloadDirectory;
use Otus\Autoservice\VehicleTable;

/**
 * ID контакта, марки и модели с портала для вебхуков и теста REST.
 */
class VehicleRestSampleData
{
    /**
     * @return array<string, mixed>
     */
    public static function resolve(): array
    {
        Loc::loadMessages(__FILE__);

        $result = [
            'ok' => false,
            'errors' => [],
            'contactId' => 0,
            'contactLabel' => '',
            'brandId' => 0,
            'brandLabel' => '',
            'modelId' => 0,
            'modelLabel' => '',
            'vehicleId' => 0,
            'vehicleLabel' => '',
        ];

        if (!Loader::includeModule('otus.autoservice')) {
            $result['errors'][] = Loc::getMessage('OTUS_AUTO_REST_SAMPLE_MODULE');

            return $result;
        }

        $contact = self::resolveContact();
        if ($contact === null) {
            $result['errors'][] = Loc::getMessage('OTUS_AUTO_REST_SAMPLE_NO_CONTACT');
        } else {
            $result['contactId'] = $contact['id'];
            $result['contactLabel'] = $contact['label'];
        }

        $brandModel = self::resolveBrandModel();
        if ($brandModel === null) {
            $result['errors'][] = Loc::getMessage('OTUS_AUTO_REST_SAMPLE_NO_BRAND');
        } else {
            $result['brandId'] = $brandModel['brandId'];
            $result['brandLabel'] = $brandModel['brandLabel'];
            $result['modelId'] = $brandModel['modelId'];
            $result['modelLabel'] = $brandModel['modelLabel'];
        }

        if ($result['contactId'] > 0) {
            $vehicle = self::resolveVehicle($result['contactId']);
            if ($vehicle !== null) {
                $result['vehicleId'] = $vehicle['id'];
                $result['vehicleLabel'] = $vehicle['label'];
            }
        }

        $result['ok'] = $result['contactId'] > 0
            && $result['brandId'] > 0
            && $result['modelId'] > 0;

        return $result;
    }

    /**
     * @return array{id: int, label: string}|null
     */
    private static function resolveContact(): ?array
    {
        if (!Loader::includeModule('crm')) {
            return null;
        }

        $row = ContactTable::getList([
            'select' => ['ID', 'NAME', 'LAST_NAME'],
            'order' => ['ID' => 'ASC'],
            'limit' => 1,
        ])->fetch();

        if (!$row) {
            return null;
        }

        $name = trim((string)$row['NAME'] . ' ' . (string)$row['LAST_NAME']);

        return [
            'id' => (int)$row['ID'],
            'label' => $name !== '' ? $name : ('ID ' . $row['ID']),
        ];
    }

    /**
     * @return array{brandId: int, brandLabel: string, modelId: int, modelLabel: string}|null
     */
    private static function resolveBrandModel(): ?array
    {
        if (!HighloadDirectory::isReady()) {
            return null;
        }

        $brands = HighloadDirectory::getBrandList();
        foreach ($brands as $brandId => $brandName) {
            $models = HighloadDirectory::getModelList((int)$brandId);
            if ($models === []) {
                continue;
            }
            $modelId = (int)array_key_first($models);
            $modelName = (string)$models[$modelId];

            return [
                'brandId' => (int)$brandId,
                'brandLabel' => (string)$brandName,
                'modelId' => $modelId,
                'modelLabel' => $modelName,
            ];
        }

        return null;
    }

    /**
     * @return array{id: int, label: string}|null
     */
    private static function resolveVehicle(int $contactId): ?array
    {
        $row = VehicleTable::getList([
            'filter' => ['=CONTACT_ID' => $contactId],
            'select' => ['ID', 'PLATE_NUMBER'],
            'order' => ['ID' => 'DESC'],
            'limit' => 1,
        ])->fetch();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int)$row['ID'],
            'label' => (string)$row['PLATE_NUMBER'],
        ];
    }
}