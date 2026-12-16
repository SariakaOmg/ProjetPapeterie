<?php
class CommandeModel
{
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $pdo = Flight::db();
        $sql = 'SELECT * FROM commandes';
        $params = [];

        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE statut = :statut';
            $params['statut'] = $statut;
        }

        $sql .= ' ORDER BY id';

        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(?string $statut = null): int
    {
        $pdo = Flight::db();
        $sql = 'SELECT COUNT(*) FROM commandes';
        $params = [];

        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE statut = :statut';
            $params['statut'] = $statut;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public static function trouver(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'SELECT id, client, montant, statut, date_cmd FROM commandes WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function creer(array $data): int
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd) VALUES (:client, :montant, :statut, :date_cmd)'
        );
        $stmt->execute([
            'client'   => (string) ($data['client'] ?? ''),
            'montant'  => (int) ($data['montant'] ?? 0),
            'statut'   => (string) ($data['statut'] ?? 'en_attente'),
            'date_cmd' => (string) ($data['date_cmd'] ?? date('Y-m-d')),
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }

        $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'UPDATE commandes
             SET client = :client, montant = :montant, statut = :statut, date_cmd = :date_cmd
             WHERE id = :id'
        );
        $stmt->execute([
            'id'       => $id,
            'client'   => (string) ($data['client'] ?? ''),
            'montant'  => (int) ($data['montant'] ?? 0),
            'statut'   => (string) ($data['statut'] ?? 'en_attente'),
            'date_cmd' => (string) ($data['date_cmd'] ?? date('Y-m-d')),
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE FROM commandes WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public static function valider(array $data): array
    {
        $erreurs = [];
        $statutsAutorises = ['en_attente', 'en cours', 'terminée', 'livrée', 'annulée'];

        if (empty($data['client']) || !is_string($data['client']) || trim($data['client']) === '') {
            $erreurs['client'] = 'obligatoire';
        }

        if (!isset($data['montant']) || !is_numeric($data['montant']) || (int) $data['montant'] < 0) {
            $erreurs['montant'] = 'entier positif attendu';
        }

        if (isset($data['statut']) && $data['statut'] !== '') {
            if (!is_string($data['statut']) || !in_array($data['statut'], $statutsAutorises, true)) {
                $erreurs['statut'] = 'statut non autorisé';
            }
        }

        if (isset($data['date_cmd']) && $data['date_cmd'] !== '') {
            $date = $data['date_cmd'];
            $dt = is_string($date) ? DateTime::createFromFormat('Y-m-d', $date) : false;
            $estValide = $dt && $dt->format('Y-m-d') === $date;

            if (!$estValide) {
                $erreurs['date_cmd'] = 'format AAAA-MM-JJ attendu';
            }
        }

        return $erreurs;
    }
}
