<?php

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #10: Обработка событий');

$listAdminUrl = '#';
$listUrl = '/services/lists/';
$dealUrl = '/crm/deal/kanban/category/0/';

if (Loader::includeModule('iblock')) {
    $iblock = IblockTable::getList([
        'filter' => ['=CODE' => 'applications', 'IBLOCK_TYPE_ID' => 'lists'],
        'select' => ['ID', 'NAME'],
        'limit' => 1,
    ])->fetch();
    if ($iblock) {
        $listId = (int) $iblock['ID'];
        $listAdminUrl = '/bitrix/admin/iblock_edit.php?type=lists&tabControl_active_tab=edit1&lang=ru&ID=' . $listId;
        $listUrl = '/services/lists/' . $listId . '/view/0/';
    }
}
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Обработчики событий элементов инфоблока и сделок CRM, взаимная синхронизация суммы и ответственного.</p>
            <ul>
                <li><strong>Список</strong> <code>applications</code> («Заявки») — свойства
                    <code>DEAL</code> (привязка к CRM-сделке),
                    <code>SUM</code> (тип Money),
                    <code>ASSIGNED</code> (привязка к пользователю).</li>
                <li><strong>Заявка → сделка</strong>
                    <code>App\Application\Event\ApplicationElementHandler</code> —
                    <code>OnAfterIBlockElementAdd</code>,
                    <code>OnBeforeIBlockElementUpdate</code> (как в
                    <code>otus.syncdealiblock</code>).</li>
                <li><strong>Сделка → заявка</strong>
                    <code>App\Application\Event\DealSyncHandler</code> —
                    <code>OnBeforeCrmDealUpdate</code>.</li>
                <li><strong>Сервис</strong> <code>App\Application\Sync\ApplicationSyncService</code> —
                    флаги <code>pushingToDeal</code> / <code>pushingToApplication</code> для обхода рекурсии.</li>
                <li>Регистрация в <code>local/php_interface/init.php</code>, PHPDoc, языковые файлы в <code>lang/ru/</code>.</li>
            </ul>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK10_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($listUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Список «Заявки»</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($dealUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Сделки CRM</span>
                        <span class="badge bg-primary">Связь с заявкой</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Application/Sync/ApplicationSyncService.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>ApplicationSyncService.php</span>
                        <span class="badge bg-dark">Логика синхронизации</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Application/Event/ApplicationElementHandler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>ApplicationElementHandler.php</span>
                        <span class="badge bg-info">События заявки</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Application/Event/DealSyncHandler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>DealSyncHandler.php</span>
                        <span class="badge bg-success">События сделки</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/php_interface/init.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/php_interface/init.php</span>
                        <span class="badge bg-secondary">Регистрация событий</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($listAdminUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Инфоблок applications в админке</span>
                        <span class="badge bg-primary">Списки</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';