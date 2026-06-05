<?php

function getJwtSecret(): string
{
    $config = require __DIR__ . '/app.php';

    return $config['jwt_secret'];
}