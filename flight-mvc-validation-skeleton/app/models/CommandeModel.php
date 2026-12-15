<?php
class CommandeModel
{
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM commandes ORDER BY id')
                   ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trouver(int $id): ?array
    {
        // TODO : requête préparée, retourne null si absent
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
        // TODO : INSERT, retourne l'id créé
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
        // TODO : UPDATE, retourne false si aucune ligne modifiée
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
        // TODO : DELETE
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
