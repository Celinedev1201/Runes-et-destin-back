<?php

require_once __DIR__ . '/../controllers/DailyDrawController.php';

Flight::route('GET /daily-draw', ['DailyDrawController', 'show']);