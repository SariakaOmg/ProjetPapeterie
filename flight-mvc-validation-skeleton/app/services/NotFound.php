<?php

function renderNotFoundPage(string $message = 'La page demandée est introuvable.'): void
{
    Flight::response()->status(404);
    Flight::render('errors/404', ['message' => $message]);
}
