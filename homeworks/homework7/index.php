<?php

use Bitrix\Main\Localization\Loc;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
require __DIR__ . '/include.php';

$APPLICATION->SetTitle('ДЗ #7: Создание кастомных полей и встраивание их в систему');
?>

    <section class="container-fluid">
        <h1 class="mb-3"><?php $APPLICATION->ShowTitle(); ?></h1>

        <h4 class="mb-3">Пояснительная записка</h4>
        <div class="mb-3">
            <p>Реализация: пользовательский тип свойства инфоблока
                и подключение JS без отдельного партнёрского модуля.</p>
            <ul>
                <li><strong>Тип свойства</strong> <code>OtusProcedureBooking</code> —
                    <code>local/App/UserTypes/ProcedureBookingProperty.php</code>,
                    регистрация в <code>local/php_interface/init.php</code> через
                    <code>OnIBlockPropertyBuildList</code>.</li>
                <li><strong>JS</strong> <code>local/js/otus/booking/procedure_booking.js</code>
                    (расширение Bitrix UI <code>otus.booking</code> из <code>local/js</code>) —
                    <code>BX.PopupWindowManager</code>,
                    <code>BX.calendar</code>, сохранение через <code>local/ajax/otus/booking_create.php</code>.</li>
                <li><strong>Сервис</strong> <code>App\Booking\BookingService</code> — создание элемента в списке
                    «Бронирование», проверка занятого времени.</li>
                <li><strong>События</strong> <code>App\Booking\Event\ElementHandler</code> — служебное значение
                    кастомного свойства = ID врача для корректного вывода в гриде.</li>
                <li>Языковые файлы в <code>lang/ru/</code>, PHPDoc у публичных методов.</li>
            </ul>
            <p class="text-muted"><?= Loc::getMessage('HOMEWORK7_DEMO_NOTE'); ?></p>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Приложение</h4>
        <p class="text-muted"><?= Loc::getMessage('HOMEWORK7_PAGE_DESCRIPTION'); ?></p>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                Ссылки для проверки
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-action">
                    <a href="/services/lists/"
                       class="d-flex justify-content-between align-items-center">
                        <span>CRM: универсальные списки (Врачи / Бронирование)</span>
                        <span class="badge bg-warning">Проверка в UI</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/App/UserTypes/ProcedureBookingProperty.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>ProcedureBookingProperty.php</span>
                        <span class="badge bg-primary">Тип свойства</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/php_interface/init.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>local/php_interface/init.php</span>
                        <span class="badge bg-dark">События</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/js/otus/booking/procedure_booking.js&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>procedure_booking.js</span>
                        <span class="badge bg-info">Попап</span>
                    </a>
                </li>
                <li class="list-group-item list-group-item-action">
                    <a href="/bitrix/admin/fileman_file_view.php?path=/local/ajax/otus/booking_create.php&lang=ru"
                       class="d-flex justify-content-between align-items-center">
                        <span>booking_create.php</span>
                        <span class="badge bg-secondary">AJAX</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';