<?php

use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #6: Написание своего модуля');
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Реализован модуль <code>otus.crmnotes</code> в каталоге
                <code>local/modules/otus.crmnotes/</code>.</p>
            <ul>
                <li><strong>Таблица БД</strong> <code>otus_crm_entity_note</code> и ORM-модель
                    <code>Otus\CrmNotes\EntityNoteTable</code> (поля привязки
                    <code>ENTITY_TYPE_ID</code>, <code>ENTITY_ID</code>).</li>
                <li><strong>Компонент</strong> <code>otus:crm.entity.notes</code> — выборка по элементу CRM и вывод
                    через <code>bitrix:main.ui.grid</code> (сортировка, постраничная навигация).</li>
                <li><strong>Событие CRM</strong> <code>onEntityDetailsTabsInitialized</code> → обработчик
                    <code>Otus\CrmNotes\Event\CrmTabsHandler</code> добавляет вкладку «Связанные записи»
                    с lazy-load через <code>lazyload.ajax.php</code>.</li>
                <li>При <strong>удалении модуля</strong> снимаются обработчики, удаляется компонент из
                    <code>/local/components/</code> и таблица (вкладка исчезает из карточки CRM).</li>
                <li>Тексты вынесены в языковые файлы <code>lang/ru/</code>, у публичных методов — PHPDoc.</li>
            </ul>
            <p class="text-muted"><?= Loc::getMessage('HOMEWORK6_DEMO_NOTE'); ?></p>
            <p>Установка: <a href="/bitrix/admin/partner_modules.php?lang=ru">Партнёрские решения</a>
                → модуль «OTUS: заметки CRM (ДЗ #6)». Проверка: откройте карточку лида, сделки, контакта или компании
                в CRM — вкладка «Связанные записи».</p>
            <p><strong>Пошаговая инструкция</strong> (как взять ID из URL, выполнить SQL, сдать ДЗ):
                <code>homeworks/homework6/TESTING-STEPS.md</code> в репозитории GitHub.</p>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK6_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                <?= Loc::getMessage('HOMEWORK6_FILES_TITLE'); ?>
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="/crm/lead/details/0/"
                       class="d-flex justify-content-between align-items-center">
                        <span>CRM: карточка сущности (вкладка после установки модуля)</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/partner_modules.php?lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>Установка модуля otus.crmnotes</span>
                        <span class="badge bg-dark">Админка</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/modules/otus.crmnotes/install/index.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/modules/otus.crmnotes/install/index.php</span>
                        <span class="badge bg-primary">Установщик</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/modules/otus.crmnotes/lib/EntityNoteTable.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>lib/EntityNoteTable.php</span>
                        <span class="badge bg-info">ORM / таблица</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/modules/otus.crmnotes/lib/Event/CrmTabsHandler.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>lib/Event/CrmTabsHandler.php</span>
                        <span class="badge bg-secondary">Вкладка CRM</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/components/otus/crm.entity.notes/class.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/components/otus/crm.entity.notes/class.php</span>
                        <span class="badge bg-secondary">Компонент + грид</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';