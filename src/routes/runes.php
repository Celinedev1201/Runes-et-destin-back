<?php

require_once __DIR__ . '/../controllers/RuneController.php';

Flight::route('POST /runes', ['RuneController', 'create']);