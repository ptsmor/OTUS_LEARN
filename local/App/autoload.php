<?php

spl_autoload_register(static function (string $className): void {
    if (!str_starts_with($className, 'App\\'))
    {
        return;
    }

    $className = substr($className, 4);
    $className = '/' . str_replace('\\', '/', $className);

    $filePath = __DIR__ . $className . '.php';

    if (file_exists($filePath))
    {
        require_once $filePath;
    }
});
