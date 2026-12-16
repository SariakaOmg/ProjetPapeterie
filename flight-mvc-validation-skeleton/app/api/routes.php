<?php
require_once __DIR__ . '/../models/CommandeModel.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/v2/CommandeControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes',     [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id',  [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes',      [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes',     [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id',  [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV2::class, 'supprimer']);
});

Flight::map('notFound', function () {
    $path = parse_url(Flight::request()->url ?? '', PHP_URL_PATH) ?? '';

    if (str_contains($path, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    Flight::response()->status(404)->write('<h1>404 - Page introuvable</h1>')->send();
});
