<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/controllers/MemberResultController.php';
require_once __DIR__ . '/../src/middlewares/JwtMiddleware.php';

$userIdMethod = new ReflectionMethod(MemberResultController::class, 'userId');
$headerMethod = new ReflectionMethod(JwtMiddleware::class, 'authorizationHeader');

$checks = [
    $userIdMethod->invoke(null, ['id' => 42]) === 42,
    $userIdMethod->invoke(null, (object) ['id' => 43]) === 43,
];

$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer test-token';
$checks[] = $headerMethod->invoke(null) === 'Bearer test-token';

unset($_SERVER['HTTP_AUTHORIZATION']);
$_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer redirected-token';
$checks[] = $headerMethod->invoke(null) === 'Bearer redirected-token';

if (in_array(false, $checks, true)) {
    fwrite(STDERR, "Authentication regression test failed.\n");
    exit(1);
}

echo "Authentication regression test passed.\n";
