<?php
 class CommandeControllerV1 {

    public static function lister(): void {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire($id): void {
        $commande = CommandeModel::findById($id);

        if ($commande) {
            http_response_code(202);
            Flight::json($commande);
        } else {
            http_response_code(404);
            Flight::json(['error' => 'Commande non trouvée']);
        }
    }
 }
?>