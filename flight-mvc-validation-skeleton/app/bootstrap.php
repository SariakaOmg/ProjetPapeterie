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

    $pdo->exec('CREATE TABLE IF NOT EXISTS password_resets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(idUser) ON DELETE CASCADE,
        token_hash TEXT NOT NULL UNIQUE,
        expires_at TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS password_reset_limits (
        email_hash TEXT PRIMARY KEY,
        request_count INTEGER NOT NULL,
        window_started_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS order_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL REFERENCES orders(idOrder) ON DELETE CASCADE,
        from_status TEXT,
        to_status TEXT NOT NULL,
        changed_by INTEGER REFERENCES users(idUser) ON DELETE SET NULL,
        actor_role TEXT NOT NULL,
        changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    $userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $requiredColumns = [
        'prenom' => 'TEXT',
        'telephone' => 'TEXT',
        'salaire' => 'REAL',
        'photo' => 'TEXT',
        'actif' => 'INTEGER NOT NULL DEFAULT 1',
        'deleted_at' => 'TEXT',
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

    // Purge les comptes du personnel après 30 jours dans la corbeille.
    $pdo->exec("UPDATE orders SET idUser = NULL WHERE idUser IN (SELECT idUser FROM users WHERE deleted_at IS NOT NULL AND deleted_at <= datetime('now', '-30 days'))");
    $pdo->exec("DELETE FROM users WHERE deleted_at IS NOT NULL AND deleted_at <= datetime('now', '-30 days')");
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/services/NotFound.php';
Flight::map('notFound', function () {
    renderNotFoundPage();
});

require_once __DIR__ . '/routes.php';
