<?php

use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #8: Модификация интерфейса на стороне клиента');
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Реализация (подключение JS через
                <code>Extension::load</code> / <code>local/js</code>) и отслеживание системных событий timeman.</p>
            <ul>
                <li><strong>Обработчик</strong> <code>App\Timeman\Event\WorkdayConfirmHandler</code> —
                    событие <code>main:OnEpilog</code>, регистрация в <code>local/php_interface/init.php</code>.</li>
                <li><strong>Расширение</strong> <code>otus.timeman.workday</code> —
                    <code>local/js/otus/timeman/workday/workday_confirm.js</code>,
                    попап <code>BX.PopupWindowManager</code>, языковые фразы в <code>lang/ru/</code>.</li>
                <li><strong>События</strong> <code>onBeforeTimeManDayStart</code>,
                    <code>onBeforeTimeManDayContinue</code>, <code>onTimeManWindowOpen</code> (как в
                    <code>yroki/primer/otus_b24-lession-19</code>) — плюс перехват кнопок «Начать»/«Продолжить»
                    в меню пользователя.</li>
                <li>PHPDoc у публичных методов PHP, тексты через <code>Loc</code> / <code>$MESS</code>.</li>
            </ul>
            <p class="text-muted"><?= Loc::getMessage('HOMEWORK8_DEMO_NOTE'); ?></p>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK8_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="/crm/deal/kanban/category/0/"
                       class="d-flex justify-content-between align-items-center">
                        <span>CRM (любая страница портала — таймер в шапке / меню пользователя)</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/Timeman/Event/WorkdayConfirmHandler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>WorkdayConfirmHandler.php</span>
                        <span class="badge bg-primary">OnEpilog</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/js/otus/timeman/workday/workday_confirm.js&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>workday_confirm.js</span>
                        <span class="badge bg-info">События timeman</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/php_interface/init.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/php_interface/init.php</span>
                        <span class="badge bg-dark">Регистрация события</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';