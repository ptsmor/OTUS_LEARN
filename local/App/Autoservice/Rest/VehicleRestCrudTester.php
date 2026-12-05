<?php

namespace App\Autoservice\Rest;

use Bitrix\Main\Localization\Loc;
use Otus\Autoservice\Rest\VehicleService;

/**
 * Проверка CRUD через входящие вебхуки.
 */
class VehicleRestCrudTester
{
    /**
     * @param array<string, mixed> $samples Результат VehicleRestSampleData::resolve()
     * @param array<string, array<string, mixed>> $webhooks IncomingWebhookInstaller::getInstalledWebhooks()
     *
     * @return array<string, mixed>
     */
    public static function runFullCrud(array $samples, array $webhooks): array
    {
        Loc::loadMessages(__FILE__);

        if (empty($samples['ok'])) {
            return [
                'success' => false,
                'error' => Loc::getMessage('OTUS_AUTO_REST_TEST_SAMPLES_INVALID'),
                'samples' => $samples,
            ];
        }

        $required = ['list', 'add', 'update', 'delete'];
        foreach ($required as $code) {
            if (empty($webhooks[$code]['callUrl'])) {
                return [
                    'success' => false,
                    'error' => Loc::getMessage('OTUS_AUTO_REST_TEST_WEBHOOK_MISSING', ['#CODE#' => $code]),
                ];
            }
        }

        $contactId = (int)$samples['contactId'];
        $brandId = (int)$samples['brandId'];
        $modelId = (int)$samples['modelId'];
        $plate = 'TST' . date('His') . '77';

        $steps = [];

        $listResponse = self::postWebhook(
            (string)$webhooks['list']['callUrl'],
            [
                'filter' => ['CONTACT_ID' => $contactId],
                'order' => ['ID' => 'DESC'],
            ]
        );
        $steps['list'] = [
            'title' => Loc::getMessage('OTUS_AUTO_REST_TEST_STEP_LIST'),
            'params' => ['filter[CONTACT_ID]' => $contactId],
            'response' => $listResponse,
        ];

        $addResponse = self::postWebhook(
            (string)$webhooks['add']['callUrl'],
            [
                'fields' => [
                    'CONTACT_ID' => $contactId,
                    'BRAND_ID' => $brandId,
                    'MODEL_ID' => $modelId,
                    'PLATE_NUMBER' => $plate,
                    'YEAR' => 2020,
                    'COLOR' => Loc::getMessage('OTUS_AUTO_REST_TEST_COLOR'),
                    'MILEAGE' => 120000,
                ],
            ]
        );
        $newId = (int)($addResponse['result']['id'] ?? 0);
        $steps['add'] = [
            'title' => Loc::getMessage('OTUS_AUTO_REST_TEST_STEP_ADD'),
            'params' => [
                'fields[CONTACT_ID]' => $contactId,
                'fields[BRAND_ID]' => $brandId,
                'fields[MODEL_ID]' => $modelId,
                'fields[PLATE_NUMBER]' => $plate,
            ],
            'response' => $addResponse,
        ];

        if ($newId <= 0) {
            return [
                'success' => false,
                'error' => Loc::getMessage('OTUS_AUTO_REST_TEST_ADD_FAILED'),
                'steps' => $steps,
            ];
        }

        $updateResponse = self::postWebhook(
            (string)$webhooks['update']['callUrl'],
            [
                'id' => $newId,
                'fields' => [
                    'MILEAGE' => 120500,
                    'PLATE_NUMBER' => $plate,
                ],
            ]
        );
        $steps['update'] = [
            'title' => Loc::getMessage('OTUS_AUTO_REST_TEST_STEP_UPDATE'),
            'params' => [
                'id' => $newId,
                'fields[MILEAGE]' => 120500,
            ],
            'response' => $updateResponse,
        ];

        $deleteResponse = self::postWebhook(
            (string)$webhooks['delete']['callUrl'],
            ['id' => $newId]
        );
        $steps['delete'] = [
            'title' => Loc::getMessage('OTUS_AUTO_REST_TEST_STEP_DELETE'),
            'params' => ['id' => $newId],
            'response' => $deleteResponse,
        ];

        $success = empty($listResponse['error'])
            && empty($addResponse['error'])
            && empty($updateResponse['error'])
            && empty($deleteResponse['error']);

        return [
            'success' => $success,
            'createdVehicleId' => $newId,
            'plate' => $plate,
            'steps' => $steps,
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function postWebhook(string $callUrl, array $params): array
    {
        $url = str_contains($callUrl, '.json') ? $callUrl : $callUrl . '.json';
        $body = self::flattenParams($params);

        if (!function_exists('curl_init')) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => $body,
                    'timeout' => 30,
                ],
            ]);
            $raw = @file_get_contents($url, false, $context);
        } else {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
        }

        if ($raw === false || $raw === '') {
            return [
                'error' => 'HTTP_ERROR',
                'error_description' => Loc::getMessage('OTUS_AUTO_REST_TEST_HTTP_ERROR'),
            ];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : ['raw' => $raw];
    }

    /**
     * @param array<string, mixed> $params
     */
    private static function flattenParams(array $params, string $prefix = ''): string
    {
        $flat = [];
        foreach ($params as $key => $value) {
            $name = $prefix === '' ? (string)$key : $prefix . '[' . $key . ']';
            if (is_array($value)) {
                $flat[] = self::flattenParams($value, $name);
            } else {
                $flat[] = rawurlencode($name) . '=' . rawurlencode((string)$value);
            }
        }

        return implode('&', array_filter($flat));
    }

    /**
     * @param array<string, mixed> $samples
     *
     * @return array<string, array<string, string>>
     */
    public static function generatorHints(array $samples): array
    {
        Loc::loadMessages(__FILE__);

        $contactId = (string)($samples['contactId'] ?? '—');
        $brandId = (string)($samples['brandId'] ?? '—');
        $modelId = (string)($samples['modelId'] ?? '—');
        $vehicleId = (string)($samples['vehicleId'] ?? '1');
        if ((int)$vehicleId <= 0) {
            $vehicleId = '1';
        }

        return [
            VehicleService::METHOD_LIST => [
                'filter[CONTACT_ID]' => $contactId,
                'order[ID]' => 'DESC',
            ],
            VehicleService::METHOD_ADD => [
                'fields[CONTACT_ID]' => $contactId,
                'fields[BRAND_ID]' => $brandId,
                'fields[MODEL_ID]' => $modelId,
                'fields[PLATE_NUMBER]' => 'A001AA77',
                'fields[YEAR]' => '2020',
                'fields[COLOR]' => Loc::getMessage('OTUS_AUTO_REST_TEST_COLOR'),
                'fields[MILEAGE]' => '50000',
            ],
            VehicleService::METHOD_UPDATE => [
                'id' => $vehicleId,
                'fields[PLATE_NUMBER]' => 'B002BB77',
                'fields[MILEAGE]' => '51000',
            ],
            VehicleService::METHOD_DELETE => [
                'id' => $vehicleId,
            ],
        ];
    }
}