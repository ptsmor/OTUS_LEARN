<?php

use Bitrix\Main\Page\Asset;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

$APPLICATION->SetTitle('Курсы валют');

Asset::getInstance()->addCss('//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css');
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>
        <p class="text-muted mb-4">
            Компонент <code>otus:currency.rate</code>. Валюта задаётся параметром «Валюта» в настройках компонента
            (список из <a href="/bitrix/admin/currencies.php">справочника валют</a>).
        </p>

        <?php
        $APPLICATION->IncludeComponent(
            'otus:currency.rate',
            '.default',
            [
                'CURRENCY' => 'USD',
            ],
            false
        );
        ?>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';