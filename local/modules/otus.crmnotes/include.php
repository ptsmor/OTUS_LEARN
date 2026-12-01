<?php

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses('otus.crmnotes', [
    'Otus\\CrmNotes\\EntityNoteTable' => 'lib/EntityNoteTable.php',
    'Otus\\CrmNotes\\Event\\CrmTabsHandler' => 'lib/Event/CrmTabsHandler.php',
]);