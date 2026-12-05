<?php

use App\Crm\ContactLastCommunication\RestActivityHandler;
use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #11: Локальное REST приложение дата последней коммуникации');

$restBase = '/local/rest/contact_last_communication';
$installUrl = $restBase . '/install.php';
$handlerUrl = $restBase . '/handler.php';
$contactsUrl = '/crm/contact/list/';
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Пользовательское поле контакта (настраивается в CRM) и локальное REST-приложение на событие создания дела.</p>
            <ul>
                <li><strong>Поле</strong> <code><?= htmlspecialcharsbx(RestActivityHandler::CONTACT_UF_FIELD) ?></code>
                    — «<?= htmlspecialcharsbx(Loc::getMessage('HOMEWORK11_CONTACT_UF_LABEL')) ?>», тип datetime.</li>
                <li><strong>Событие</strong> <code>ONCRMACTIVITYADD</code>
                    (onCrmActivityAdd) — при сохранении дела в карточке клиента.</li>
                <li><strong>Локальное приложение</strong> <code><?= htmlspecialcharsbx($restBase) ?>/</code>
                    (install.php, handler.php, CRest):
                    <code>crm.activity.get</code> → контакт → <code>crm.contact.update</code>.</li>
                <li><strong>Обработчик</strong> <code>App\Crm\ContactLastCommunication\RestActivityHandler</code>.
                    При установке — <code>event.bind</code>. PHPDoc, языковые файлы в <code>lang/ru/</code>.</li>
            </ul>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK11_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($contactsUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Контакты CRM (тест: создать дело в таймлайне)</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/devops/list/"
                       class="d-flex justify-content-between align-items-center">
                        <span>Локальные приложения (devops/list)</span>
                        <span class="badge bg-primary">Переустановить</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($installUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Установщик локального приложения (install.php)</span>
                        <span class="badge bg-primary">REST</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($handlerUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>URL обработчика (handler.php)</span>
                        <span class="badge bg-secondary">ONCRMACTIVITYADD</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/userfield_edit.php?lang=ru&amp;ENTITY_ID=CRM_CONTACT"
                       class="d-flex justify-content-between align-items-center">
                        <span>Пользовательские поля контакта</span>
                        <span class="badge bg-info"><?= htmlspecialcharsbx(RestActivityHandler::CONTACT_UF_FIELD) ?></span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Crm/ContactLastCommunication/RestActivityHandler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>RestActivityHandler.php</span>
                        <span class="badge bg-dark">Обработка события</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/rest/contact_last_communication/handler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/rest/contact_last_communication/handler.php</span>
                        <span class="badge bg-success">Точка входа REST</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';