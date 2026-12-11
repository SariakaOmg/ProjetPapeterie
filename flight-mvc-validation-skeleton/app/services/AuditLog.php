<?php

class AuditLog
{
    public static function record(string $action, ?string $targetType = null, ?int $targetId = null, ?string $targetName = null, string $details = ''): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $user = $_SESSION['user'] ?? [];
        $actorId = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $actorName = trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? ''));
        if ($actorName === '') $actorName = (string) ($user['email'] ?? 'Système');

        $stmt = Flight::db()->prepare('INSERT INTO AuditLog (action, actor_id, actor_name, target_type, target_id, target_name, details)
            VALUES (:action, :actor_id, :actor_name, :target_type, :target_id, :target_name, :details)');
        $stmt->execute([
            'action' => $action,
            'actor_id' => $actorId > 0 ? $actorId : null,
            'actor_name' => $actorName,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_name' => $targetName,
            'details' => $details,
        ]);
    }

    public static function search(?string $action, ?int $actorId, ?string $date, int $limit, int $offset): array
    {
        [$where, $params] = self::filters($action, $actorId, $date);
        $stmt = Flight::db()->prepare("SELECT id, action, actor_id, actor_name, target_type, target_id, target_name, details, created_at
            FROM AuditLog $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function count(?string $action, ?int $actorId, ?string $date): int
    {
        [$where, $params] = self::filters($action, $actorId, $date);
        $stmt = Flight::db()->prepare("SELECT COUNT(*) FROM AuditLog $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function actors(): array
    {
        return Flight::db()->query('SELECT actor_id, actor_name FROM AuditLog GROUP BY actor_id, actor_name ORDER BY actor_name COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function filters(?string $action, ?int $actorId, ?string $date): array
    {
        $conditions = [];
        $params = [];
        if ($action !== null && $action !== '') {
            $conditions[] = 'action = :action';
            $params['action'] = $action;
        }
        if ($actorId !== null && $actorId > 0) {
            $conditions[] = 'actor_id = :actor_id';
            $params['actor_id'] = $actorId;
        }
        if ($date !== null && $date !== '') {
            $conditions[] = "date(created_at) = :date";
            $params['date'] = $date;
        }
        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }
}
