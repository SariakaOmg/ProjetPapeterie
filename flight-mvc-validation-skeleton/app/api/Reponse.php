<?php
class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string|array $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }
}
