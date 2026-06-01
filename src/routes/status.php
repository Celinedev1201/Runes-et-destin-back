<?php

Flight::route('GET /', function () {
    Flight::json([
        'message' => 'API Runes et Destin'
    ]);
});

Flight::route('GET /api/status', function () {
    Flight::json([
        'status' => 'ok',
        'api' => 'Runes et Destin'
    ]);
});