<?php
require_once __DIR__ . '/../Reponse.php';
require_once __DIR__ . '/CommandePresenterV2.php';

class CommandeControllerV2
{
    public static function lister(): void
    {
        $query = Flight::request()->query;
        $statut = isset($query['statut']) ? trim((string) $query['statut']) : null;
        $page = max(1, (int) ($query['page'] ?? 1));
        $limite = (int) ($query['limite'] ?? 10);
        if ($limite < 1 || $limite > 100) {
            self::erreur('VALIDATION', 'Paramètres invalides', ['limite' => 'entier entre 1 et 100 attendu'], 400);
            return;
        }
        $decalage = ($page - 1) * $limite;

        $liste = CommandeModel::lister($statut !== '' ? $statut : null, $limite, $decalage);
        $total = CommandeModel::compter($statut !== '' ? $statut : null);

        Reponse::ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $liste),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
        ], 200);
    }

    public static function lire($id): void
    {
        $idInt = self::idValide($id);
        if ($idInt === null) {
            return;
        }

        $commande = CommandeModel::trouver($idInt);
        if (!$commande) {
            self::erreur('NOT_FOUND', 'Commande non trouvée', [], 404);
            return;
        }

        Reponse::ok(['data' => CommandePresenterV2::presenter($commande)], 200);
    }

    private static function corpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            self::erreur('BAD_REQUEST', 'Corps JSON invalide', [], 400);
            return null;
        }
        return $data;
    }

    private static function idValide($id): ?int
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            self::erreur('BAD_REQUEST', 'Identifiant invalide', ['id' => 'entier positif attendu'], 400);
            return null;
        }
        return (int) $id;
    }

    private static function normaliser(array $data): array
    {
        $payload = $data;
        if (isset($data['date_commande']) && !isset($data['date_cmd'])) {
            $payload['date_cmd'] = $data['date_commande'];
        }
        if (isset($data['montant']) && is_array($data['montant'])) {
            $payload['montant'] = $data['montant']['valeur'] ?? $data['montant'];
        }
        return $payload;
    }

    private static function erreur(string $code, string $message, array $champs, int $http): void
    {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => $champs,
            ],
        ], $http);
    }

    public static function creer(): void
    {
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }

        $payload = self::normaliser($data);
        $erreurs = CommandeModel::valider($payload);
        if (!empty($erreurs)) {
            self::erreur('VALIDATION', 'Données invalides', $erreurs, 400);
            return;
        }

        $id = CommandeModel::creer($payload);
        $commande = CommandeModel::trouver($id);
        Flight::response()->header('Location', '/api/v2/commandes/' . $id);
        Reponse::ok(['data' => CommandePresenterV2::presenter($commande ?? ['id' => $id] + $payload)], 201);
    }

    public static function modifier($id): void
    {
        $idInt = self::idValide($id);
        $data = $idInt !== null ? self::corpsJson() : null;
        if ($idInt === null || $data === null) {
            return;
        }

        $existante = CommandeModel::trouver($idInt);
        if (!$existante) {
            self::erreur('NOT_FOUND', 'Commande non trouvée', [], 404);
            return;
        }

        $payload = array_merge($existante, self::normaliser($data));
        $erreurs = CommandeModel::valider($payload);
        if (!empty($erreurs)) {
            self::erreur('VALIDATION', 'Données invalides', $erreurs, 400);
            return;
        }

        CommandeModel::modifier($idInt, $payload);
        $commande = CommandeModel::trouver($idInt);
        Reponse::ok(['data' => CommandePresenterV2::presenter($commande)], 200);
    }

    public static function supprimer($id): void
    {
        $idInt = self::idValide($id);
        if ($idInt === null) {
            return;
        }

        if (!CommandeModel::supprimer($idInt)) {
            self::erreur('NOT_FOUND', 'Commande non trouvée', [], 404);
            return;
        }

        Flight::response()->status(204)->send();
    }
}
