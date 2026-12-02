<?php

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #9: Написание своих активити для БП');

$listAdminUrl = '#';
$listUrl = '/services/lists/';
$bpAdminHint = '/services/lists/';

if (Loader::includeModule('iblock')) {
    $iblock = IblockTable::getList([
        'filter' => ['=CODE' => 'work_orders', 'IBLOCK_TYPE_ID' => 'lists'],
        'select' => ['ID', 'NAME'],
        'limit' => 1,
    ])->fetch();
    if ($iblock) {
        $listId = (int) $iblock['ID'];
        $listAdminUrl = '/bitrix/admin/iblock_edit.php?type=lists&tabControl_active_tab=edit1&lang=ru&ID=' . $listId;
        $listUrl = '/services/lists/' . $listId . '/view/0/';
        $bpAdminHint = '/bizproc/processes/' . $listId . '/bp/';
    }
}
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Кастомные activity для бизнес-процессов, интеграция с DaData и создание сущностей CRM.</p>
            <ul>
                <li><strong>Список</strong> <code>work_orders</code> — поля
                    <code>SUM</code>, <code>CUSTOMER_INN</code>, <code>CUSTOMER</code>, <code>WORK_TYPE</code>
                    (миграция <code>Version20261202140000_OtusHomework9WorkOrders</code> — список и шаблон БП).</li>
                <li><strong>Активити</strong> <code>CompanyByInnActivity</code> —
                    ИНН → DaData → компания в CRM (повторное использование в конструкторе БП).</li>
                <li><strong>Активити</strong> <code>WorkOrderFillActivity</code> —
                    ID компании → свойство «Заказчик», сделка по сумме и виду работ.</li>
                <li><strong>БП</strong> при создании элемента: цепочка из двух активити
                    (<code>WorkOrderWorkflowInstaller</code>).</li>
                <li><strong>Сервисы</strong>
                    <code>App\Bizproc\Crm\CompanyByInnService</code>,
                    <code>App\Integration\Dadata\DadataClient</code> — PHPDoc, языковые файлы.</li>
            </ul>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK9_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($listUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Список «Заказы»</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($bpAdminHint) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Бизнес-процессы списка</span>
                        <span class="badge bg-primary">Шаблон БП</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/crm/company/list/"
                       class="d-flex justify-content-between align-items-center">
                        <span>Компании CRM</span>
                        <span class="badge bg-success">После БП</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/crm/deal/kanban/category/0/"
                       class="d-flex justify-content-between align-items-center">
                        <span>Сделки CRM</span>
                        <span class="badge bg-info">После БП</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/activities/custom/companybyinnactivity/companybyinnactivity.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>CompanyByInnActivity</span>
                        <span class="badge bg-secondary">Активити</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Bizproc/Crm/CompanyByInnService.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>CompanyByInnService.php</span>
                        <span class="badge bg-dark">DaData + CRM</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="<?= htmlspecialcharsbx($listAdminUrl) ?>"
                       class="d-flex justify-content-between align-items-center">
                        <span>Инфоблок work_orders в админке</span>
                        <span class="badge bg-primary">Списки</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';