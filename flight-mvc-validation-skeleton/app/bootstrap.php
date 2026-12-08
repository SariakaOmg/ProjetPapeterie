<?php

$dbPath = __DIR__ . '/../database/papeterie.sqlite';

Flight::register('db', 'PDO', [
    'sqlite:' . $dbPath,
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ],
], function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON;');
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';