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

    $userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $requiredColumns = [
        'prenom' => 'TEXT',
        'telephone' => 'TEXT',
        'salaire' => 'REAL',
        'photo' => 'TEXT',
        'actif' => 'INTEGER NOT NULL DEFAULT 1',
    ];

    foreach ($requiredColumns as $column => $type) {
        if (!in_array($column, $userColumns, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN ' . $column . ' ' . $type);
        }
    }

    $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('reference', $productColumns, true)) {
        $pdo->exec('ALTER TABLE products ADD COLUMN reference TEXT');
    }

    $orderColumns = $pdo->query('PRAGMA table_info(orders)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('idUser', $orderColumns, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN idUser INTEGER REFERENCES users(idUser)');
    }
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';
