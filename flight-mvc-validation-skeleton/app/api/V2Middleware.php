<?php
class V2Middleware
{
    public function before(): void
    {
        Flight::response()->header('X-API-Version', '2');
    }
}
