<?php
require_once __DIR__ . '/../models/CommandeModel.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/v2/CommandeControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/V2Middleware.php';

Flight::route('GET /api', function () {
    Reponse::ok([
        'versions' => [
            ['version' => 'v1', 'etat' => 'dépréciée', 'url' => '/api/v1/commandes'],
            ['version' => 'v2', 'etat' => 'stable',    'url' => '/api/v2/commandes'],
        ],
    ], 200);
});

// Négociation par en-tête Accept en plus de l'URL (ex: Accept: application/vnd.monapp.v2+json)
$negotiate = function (string $methodV1, string $methodV2, ...$args): void {
    $accept = (string) (Flight::request()->getHeader('Accept') ?? '');
    $useV1 = (bool) (preg_match('/vnd\.monapp\.v(\d+)\+json/i', $accept, $m) && $m[1] === '1');
    $r = Flight::response();
    $r->header('X-API-Version', $useV1 ? '1' : '2');
    if ($useV1) {
        $r->header('Deprecation', 'true');
        $r->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $r->header('Link', '</api/v2>; rel="successor-version"');
        call_user_func([CommandeControllerV1::class, $methodV1], ...$args);
    } else {
        call_user_func([CommandeControllerV2::class, $methodV2], ...$args);
    }
};
Flight::route('GET /api/commandes', function () use ($negotiate) { $negotiate('lister', 'lister'); });
Flight::route('GET /api/commandes/@id', function ($id) use ($negotiate) { $negotiate('lire', 'lire', $id); });
Flight::route('POST /api/commandes', function () use ($negotiate) { $negotiate('creer', 'creer'); });
Flight::route('PUT /api/commandes/@id', function ($id) use ($negotiate) { $negotiate('modifier', 'modifier', $id); });
Flight::route('DELETE /api/commandes/@id', function ($id) use ($negotiate) { $negotiate('supprimer', 'supprimer', $id); });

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
}, [new V2Middleware()]);

Flight::map('notFound', function () {
    $path = parse_url(Flight::request()->url ?? '', PHP_URL_PATH) ?? '';

    if (str_contains($path, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    Flight::response()->status(404)->write('<h1>404 - Page introuvable</h1>')->send();
});
