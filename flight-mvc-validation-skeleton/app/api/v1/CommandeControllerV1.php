<?php
require_once __DIR__ . '/../Reponse.php';
 class CommandeControllerV1 {

    public static function lister(): void {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire($id): void {
        if (!is_numeric($id) || (int) $id <= 0) {
            Reponse::erreur('Identifiant invalide', 400);
            return;
        }

        $commande = CommandeModel::trouver((int) $id);

        if (!$commande) {
            Reponse::erreur('Commande non trouvee', 404);
            return;
        }

        Reponse::ok($commande, 200);
    }

    private static function corpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    private static function idValide($id): ?int
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            Reponse::erreur('Identifiant invalide', 400);
            return null;
        }
        return (int) $id;
    }

    public static function creer(): void
    {
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if (!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }

        $id = CommandeModel::creer($data);
        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(CommandeModel::trouver($id) ?? ['id' => $id], 201);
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
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        $payload = array_merge($existante, $data);
        $erreurs = CommandeModel::valider($payload);
        if (!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }

        CommandeModel::modifier($idInt, $payload);
        Reponse::ok(CommandeModel::trouver($idInt), 200);
    }

    public static function supprimer($id): void
    {
        $idInt = self::idValide($id);
        if ($idInt === null) {
            return;
        }

        if (!CommandeModel::supprimer($idInt)) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        Flight::response()->status(204)->send();
    }
 }
?>