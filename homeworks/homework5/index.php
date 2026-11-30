<?php

use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #5: Разработка собственного компонента');
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Создан собственный компонент <code>otus:currency.rate</code> в каталоге
                <code>local/components/otus/currency.rate/</code>.</p>
            <ul>
                <li>Один параметр <strong>«Валюта»</strong> — выпадающий список (<code>LIST</code>) в
                    <code>.parameters.php</code>, значения берутся из ORM <code>Bitrix\Currency\CurrencyTable</code>
                    (тот же справочник, что и <code>/bitrix/admin/currencies.php</code>).</li>
                <li>Класс компонента (<code>class.php</code>) получает актуальный курс через
                    <code>CurrencyRateTable</code> (последняя запись по дате), при отсутствии — из полей
                    справочника валют.</li>
                <li>Шаблон <code>templates/.default/template.php</code> выводит название валюты, курс и дату.</li>
                <li>Тексты вынесены в языковые файлы <code>lang/ru/</code>.</li>
            </ul>
            <p>Компонент размещён на странице <a href="/otus/currencies.php">/otus/currencies.php</a>.</p>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK5_PAGE_DESCRIPTION'); ?></p>

        <div class="mb-5">
            <?php
            $APPLICATION->IncludeComponent(
                'otus:currency.rate',
                '.default',
                [
                    'CURRENCY' => 'EUR',
                ],
                false
            );
            ?>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                <?= Loc::getMessage('HOMEWORK5_FILES_TITLE'); ?>
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="/otus/currencies.php"
                       class="d-flex justify-content-between align-items-center">
                        <span>otus/currencies.php</span>
                        <span class="badge bg-warning">Страница с компонентом</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/components/otus/currency.rate/class.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/components/otus/currency.rate/class.php</span>
                        <span class="badge bg-primary">Класс компонента</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/components/otus/currency.rate/.parameters.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/components/otus/currency.rate/.parameters.php</span>
                        <span class="badge bg-info">Параметры (валюта)</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/components/otus/currency.rate/templates/.default/template.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/components/otus/currency.rate/templates/.default/template.php</span>
                        <span class="badge bg-secondary">Шаблон</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/currencies.php"
                       class="d-flex justify-content-between align-items-center">
                        <span>/bitrix/admin/currencies.php</span>
                        <span class="badge bg-dark">Справочник валют</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';