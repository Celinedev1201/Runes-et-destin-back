<?php

class StatusController
{
    public static function home()
    {
        Flight::json([
            'message' => 'API Runes et Destin'
        ]);
    }

    public static function status()
    {
        Flight::json([
            'status' => 'ok',
            'api' => 'Runes et Destin'
        ]);
    }
}