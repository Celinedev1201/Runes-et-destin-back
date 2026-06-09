<?php

require_once __DIR__ . '/../controllers/RuneController.php';

Flight::route('GET /runes', ['RuneController', 'index']);

Flight::route('GET /admin/stats', ['RuneController', 'stats']);

Flight::route('GET /runes/@id', ['RuneController', 'show']);

Flight::route('POST /runes', ['RuneController', 'create']);

Flight::route('PUT /runes/@id', ['RuneController', 'update']);

Flight::route('DELETE /runes/@id', ['RuneController', 'delete']);

