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
    $pdo->exec('CREATE TABLE IF NOT EXISTS email_verification_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(idUser) ON DELETE CASCADE,
        token_hash TEXT NOT NULL UNIQUE,
        pending_email TEXT,
        expires_at TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS email_verification_limits (
        email_hash TEXT PRIMARY KEY,
        request_count INTEGER NOT NULL,
        window_started_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS AuditLog (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        action TEXT NOT NULL,
        actor_id INTEGER REFERENCES users(idUser) ON DELETE SET NULL,
        actor_name TEXT NOT NULL DEFAULT \'Système\',
        target_type TEXT,
        target_id INTEGER,
        target_name TEXT,
        details TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS user_preferences (
        user_id INTEGER PRIMARY KEY REFERENCES users(idUser) ON DELETE CASCADE,
        language TEXT NOT NULL DEFAULT "fr" CHECK (language IN ("fr", "en")),
        notifications INTEGER NOT NULL DEFAULT 1,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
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
    if (!in_array('email_verified_at', $userColumns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
        $pdo->exec("UPDATE users SET email_verified_at = datetime('now') WHERE email IS NOT NULL AND TRIM(email) <> ''");
    }

    $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('reference', $productColumns, true)) {
        $pdo->exec('ALTER TABLE products ADD COLUMN reference TEXT');
    }

    $orderColumns = $pdo->query('PRAGMA table_info(orders)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('idUser', $orderColumns, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN idUser INTEGER REFERENCES users(idUser)');
    }
    if (!in_array('request_key', $orderColumns, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN request_key TEXT');
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_orders_request_key ON orders(request_key) WHERE request_key IS NOT NULL');

    $lineColumns = $pdo->query('PRAGMA table_info(order_lines)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('line_key', $lineColumns, true)) {
        $pdo->exec('ALTER TABLE order_lines ADD COLUMN line_key TEXT');
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_order_lines_line_key ON order_lines(line_key) WHERE line_key IS NOT NULL');
    $pdo->exec("UPDATE orders SET statut = CASE LOWER(statut)
        WHEN 'validee' THEN 'en cours' WHEN 'validée' THEN 'en cours'
        WHEN 'terminee' THEN 'terminée' WHEN 'livree' THEN 'livrée' WHEN 'annulee' THEN 'annulée'
        ELSE statut END");

    // Purge les comptes du personnel après 30 jours dans la corbeille.
    $pdo->exec("INSERT INTO AuditLog (action, actor_name, target_type, target_id, target_name, details, created_at)
        SELECT 'user.permanently_deleted', 'Système', 'user', idUser, TRIM(COALESCE(prenom, '') || ' ' || COALESCE(nom, '')),
               'Suppression automatique après 30 jours dans la corbeille.', datetime('now')
        FROM users WHERE deleted_at IS NOT NULL AND deleted_at <= datetime('now', '-30 days')");
    $pdo->exec("UPDATE orders SET idUser = NULL WHERE idUser IN (SELECT idUser FROM users WHERE deleted_at IS NOT NULL AND deleted_at <= datetime('now', '-30 days'))");
    $pdo->exec("DELETE FROM users WHERE deleted_at IS NOT NULL AND deleted_at <= datetime('now', '-30 days')");
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/services/NotFound.php';
Flight::map('notFound', function () {
    renderNotFoundPage();
});

require_once __DIR__ . '/routes.php';
