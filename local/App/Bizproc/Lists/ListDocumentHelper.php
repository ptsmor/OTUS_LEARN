<?php

namespace App\Bizproc\Lists;

use Bitrix\Main\Loader;
use CIBlockElement;

/**
 * Разбор документа списка и чтение свойств элемента.
 */
class ListDocumentHelper
{
    /**
     * @param array<int|string, mixed> $documentId
     * @param array<int, string> $documentType
     *
     * @return array{0: int, 1: int}
     */
    public static function parseListDocumentId(array $documentId, array $documentType): array
    {
        $complexId = trim((string) ($documentId[2] ?? ''));
        if ($complexId === '') {
            throw new \RuntimeException('Пустой идентификатор документа БП.');
        }

        if (str_contains($complexId, '_')) {
            [$iblockId, $elementId] = explode('_', $complexId, 2);

            return [(int) $iblockId, (int) $elementId];
        }

        $typeSuffix = trim((string) ($documentType[2] ?? ''));
        if (preg_match('/iblock_(\d+)/i', $typeSuffix, $matches)) {
            return [(int) $matches[1], (int) $complexId];
        }

        if (ctype_digit($typeSuffix)) {
            return [(int) $typeSuffix, (int) $complexId];
        }

        throw new \RuntimeException('Не удалось определить IBLOCK_ID и ELEMENT_ID документа списка.');
    }

    /**
     * @param int $iblockId
     * @param int $elementId
     * @param string $code
     *
     * @return string
     */
    public static function getPropertyValueByCode(int $iblockId, int $elementId, string $code): string
    {
        if (!Loader::includeModule('iblock')) {
            return '';
        }

        $values = [];
        $iterator = CIBlockElement::GetProperty($iblockId, $elementId, 'sort', 'asc', ['CODE' => $code]);
        while ($row = $iterator->Fetch()) {
            if ($row['VALUE'] !== '' && $row['VALUE'] !== null) {
                $values[] = $row['VALUE'];
            }
        }

        if ($values === []) {
            return '';
        }

        return (string) ($values[0] ?? '');
    }

    /**
     * ИНН: параметр активити → поля документа → свойство инфоблока.
     *
     * @param array<int|string, mixed> $documentId
     * @param array<int, string> $documentType
     * @param string $innFromActivity
     */
    public static function resolveInn(
        array $documentId,
        array $documentType,
        string $innFromActivity,
        string $propertyCode = 'CUSTOMER_INN'
    ): string {
        $inn = preg_replace('/\D+/', '', $innFromActivity) ?? '';
        if ($inn !== '') {
            return $inn;
        }

        $inn = self::resolveInnFromDocumentService($documentId, $documentType, $propertyCode);
        if ($inn !== '') {
            return $inn;
        }

        try {
            [$iblockId, $elementId] = self::parseListDocumentId($documentId, $documentType);
            $inn = preg_replace(
                '/\D+/',
                '',
                self::getPropertyValueByCode($iblockId, $elementId, $propertyCode)
            ) ?? '';
        } catch (\Throwable) {
            $inn = '';
        }

        return $inn;
    }

    /**
     * @param array<int|string, mixed> $documentId
     * @param array<int, string> $documentType
     */
    private static function resolveInnFromDocumentService(
        array $documentId,
        array $documentType,
        string $propertyCode
    ): string {
        if (!class_exists(\CBPRuntime::class)) {
            return '';
        }

        $runtime = \CBPRuntime::GetRuntime(true);
        $documentService = $runtime->GetService('DocumentService');
        if (!$documentService) {
            return '';
        }

        $fieldCandidates = [
            'PROPERTY_' . $propertyCode,
            $propertyCode,
            'PROPERTY_CUSTOMER_INN',
            'CUSTOMER_INN',
        ];

        foreach ($fieldCandidates as $fieldId) {
            $raw = (string) $documentService->getFieldValue(
                $documentId,
                $fieldId,
                $documentType
            );
            if ($raw === '') {
                continue;
            }

            $digits = preg_replace('/\D+/', '', $raw) ?? '';
            if ($digits !== '') {
                return $digits;
            }
        }

        $fields = $documentService->GetDocumentFields($documentType);
        if (!is_array($fields)) {
            return '';
        }

        foreach ($fields as $fieldId => $fieldMeta) {
            if (!is_string($fieldId)) {
                continue;
            }

            if (
                stripos($fieldId, 'INN') === false
                && stripos($fieldId, 'CUSTOMER_INN') === false
                && stripos((string) ($fieldMeta['Name'] ?? ''), 'ИНН') === false
            ) {
                continue;
            }

            $raw = (string) $documentService->getFieldValue($documentId, $fieldId, $documentType);
            $digits = preg_replace('/\D+/', '', $raw) ?? '';
            if ($digits !== '') {
                return $digits;
            }
        }

        return '';
    }
}