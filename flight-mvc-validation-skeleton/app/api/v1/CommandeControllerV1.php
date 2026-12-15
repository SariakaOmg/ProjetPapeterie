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
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        Reponse::ok($commande, 200);
    }
 }
?>