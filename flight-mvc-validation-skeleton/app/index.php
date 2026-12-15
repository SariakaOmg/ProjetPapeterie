<?php
<<<<<<< HEAD
error_log('URI: ' . ($_SERVER['REQUEST_URI'] ?? ''));
=======
// Dans index.php (après l'autoloader / initialisation de Flight)
require_once __DIR__ . '/api/Reponse.php';
require_once __DIR__ . '/api/v1/CommandeControllerV1.php';
require_once __DIR__ . '/api/v1/CommandePresenterV1.php';
>>>>>>> 91a112d (modifications)

require_once __DIR__ . '/api/routes.php';

Flight::start();