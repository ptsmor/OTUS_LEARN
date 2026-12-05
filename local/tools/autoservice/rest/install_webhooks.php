<?php

/**
 * Создание входящих вебхуков REST гаража (модуль otus.autoservice уже должен быть на портале).
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use App\Autoservice\Rest\IncomingWebhookInstaller;
use Bitrix\Main\Loader;
use Bitrix\Rest\Engine\ScopeManager;

global $USER;

if (!is_object($USER) || !$USER->IsAdmin()) {
    echo 'Доступ только для администратора.';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
    return;
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/App/autoload.php';

if (!Loader::includeModule('rest')) {
    echo 'Нужен модуль rest.';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
    return;
}

if (!Loader::includeModule('otus.autoservice')) {
    echo 'Модуль otus.autoservice не подключён. На учебном портале он уже установлен — проверьте каталог local/modules.';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
    return;
}

ScopeManager::cleanCache();
$result = IncomingWebhookInstaller::ensureWebhooks((int)$USER->GetID());

header('Content-Type: text/html; charset=utf-8');
echo '<h1>Установка вебхуков REST гаража</h1>';
echo '<p><a href="test_crud.php">Перейти к тесту CRUD</a></p><pre>';
print_r($result);
echo '</pre>';

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';