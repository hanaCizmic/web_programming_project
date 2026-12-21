<?php
require_once __DIR__ . '/RouteResponder.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/UserService.php';

$authService = new AuthService();
$userService = new UserService();

Flight::route('POST /users', function () use ($userService) {
    RouteResponder::run(function () use ($userService) {
        return RouteResponder::success(
            $userService->register(RouteResponder::requestData()),
            201
        );
    });
});

Flight::route('POST /auth/login', function () use ($authService) {
    RouteResponder::run(function () use ($authService) {
        $result = $authService->login(RouteResponder::requestData());
        if ($result === null) {
            return RouteResponder::error('Invalid email or password.', 401);
        }

        return RouteResponder::success($result);
    });
});
