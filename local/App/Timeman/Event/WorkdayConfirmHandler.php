<?php

namespace App\Timeman\Event;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;

/**
 * Подключение JS-подтверждения перед стартом / продолжением рабочего дня.
 */
class WorkdayConfirmHandler
{
    /**
     * Подгружает расширение otus.timeman.workday на публичных страницах портала.
     *
     * @return void
     */
    public static function onEpilog(): void
    {
        global $USER;

        if (!is_object($USER) || !$USER->IsAuthorized()) {
            return;
        }

        if (!Loader::includeModule('timeman')) {
            return;
        }

        $request = Application::getInstance()->getContext()->getRequest();
        $page = (string)$request->getRequestedPage();
        if (str_starts_with($page, '/bitrix/admin/')) {
            return;
        }

        Extension::load('otus.timeman.workday');
    }
}