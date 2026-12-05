<?php

use App\Autoservice\Rest\IncomingWebhookInstaller;
use Bitrix\Main\Localization\Loc;
use Otus\Autoservice\Rest\VehicleService;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #12: Собственные обработчики REST');

$webhooks = IncomingWebhookInstaller::getInstalledWebhooks();
$installUrl = '/local/tools/autoservice/rest/install_webhooks.php';

$webhookLinkLabels = [
    'list' => 'Вебхук: получение списка автомобилей',
    'add' => 'Вебхук: добавление автомобиля',
    'update' => 'Вебхук: обновление автомобиля',
    'delete' => 'Вебхук: удаление автомобиля',
];
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Сущность — автомобиль в гараже контакта (таблица <code>otus_autoservice_vehicle</code>,
                ORM <code>Otus\Autoservice\VehicleTable</code>). Модуль <code>otus.autoservice</code>
                на портале уже установлен (проект автосервиса); для ДЗ добавлены только REST и вебхуки.</p>
            <ul>
                <li><strong>Обработчик REST</strong> — событие <code>OnRestServiceBuildDescription</code>
                    в <code>local/php_interface/init.php</code>, класс
                    <code>Otus\Autoservice\Rest\VehicleService</code> (<code>IRestService</code>).</li>
                <li><strong>Scope</strong> <code><?= htmlspecialcharsbx(VehicleService::SCOPE) ?></code>,
                    CRUD-методы:
                    <code><?= htmlspecialcharsbx(VehicleService::METHOD_LIST) ?></code>,
                    <code><?= htmlspecialcharsbx(VehicleService::METHOD_ADD) ?></code>,
                    <code><?= htmlspecialcharsbx(VehicleService::METHOD_UPDATE) ?></code>,
                    <code><?= htmlspecialcharsbx(VehicleService::METHOD_DELETE) ?></code>.</li>
                <li><strong>Вебхуки</strong> — по одному на операцию, генератор запросов:
                    <code>App\Autoservice\Rest\IncomingWebhookInstaller</code>.</li>
                <li><strong>Логирование</strong> запроса и ответа —
                    <code>App\Debug\Log</code>, файл <code>local/logs/otus_autoservice_rest_vehicle.log</code>.</li>
                <li>Тексты в <code>lang/ru/</code>, у публичных методов — PHPDoc.</li>
            </ul>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK12_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="/devops/list/"
                       class="d-flex justify-content-between align-items-center">
                        <span>Разработчикам — входящие вебхуки (REST гараж)</span>
                        <span class="badge bg-primary">Генератор запросов</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/crm/contact/list/"
                       class="d-flex justify-content-between align-items-center">
                        <span>Контакты CRM (гараж, вкладка модуля)</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <?php
                foreach (['list', 'add', 'update', 'delete'] as $code) {
                    $editUrl = isset($webhooks[$code]['editUrl']) ? (string)$webhooks[$code]['editUrl'] : '/devops/list/';
                    ?>
                    <li class="list-group-item list-group-item-action">
                        <a href="<?= htmlspecialcharsbx($editUrl) ?>"
                           class="d-flex justify-content-between align-items-center">
                            <span><?= htmlspecialcharsbx($webhookLinkLabels[$code]) ?></span>
                            <span class="badge bg-warning">Вебхук</span>
                        </a>
                    </li>
                <?php } ?>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($installUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Создание входящих вебхуков (install_webhooks.php, один раз после деплоя)</span>
                        <span class="badge bg-secondary">Вебхуки</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/logs/otus_autoservice_rest_vehicle.log&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>Лог REST-вызовов (otus_autoservice_rest_vehicle.log)</span>
                        <span class="badge bg-dark">Лог</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/modules/otus.autoservice/lib/Rest/VehicleService.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>VehicleService.php — CRUD и регистрация методов</span>
                        <span class="badge bg-info">REST</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Autoservice/Rest/IncomingWebhookInstaller.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>IncomingWebhookInstaller.php</span>
                        <span class="badge bg-info">Вебхуки</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/php_interface/init.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/php_interface/init.php</span>
                        <span class="badge bg-secondary">OnRestServiceBuildDescription</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';