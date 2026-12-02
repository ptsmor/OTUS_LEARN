<?php

namespace App\Integration\Dadata;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;

/**
 * Обёртка над локальным классом {@see \Dadata} с ключами из настроек портала.
 */
class DadataClient
{
    private const OPTION_MODULE = 'prowork.dadata';

  /**
     * Возвращает пару token/secret из опций модуля.
     *
     * @return array{token: string, secret: string}
     */
    public static function getCredentials(): array
    {
        Loc::loadMessages(__FILE__);

        return [
            'token' => (string) Option::get(self::OPTION_MODULE, 'dadata_token', ''),
            'secret' => (string) Option::get(self::OPTION_MODULE, 'dadata_secret', ''),
        ];
    }

    /**
     * @throws \RuntimeException
     */
    public static function create(): \Dadata
    {
        $credentials = self::getCredentials();
        if ($credentials['token'] === '' || $credentials['secret'] === '') {
            throw new \RuntimeException(Loc::getMessage('OTUS_DADATA_CREDENTIALS_EMPTY'));
        }

        if (!class_exists(\Dadata::class)) {
            require_once $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/classes/Dadata.php';
        }

        return new \Dadata($credentials['token'], $credentials['secret']);
    }
}