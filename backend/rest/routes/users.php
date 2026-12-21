<?php
require_once __DIR__ . '/RouteResponder.php';
require_once __DIR__ . '/../services/UserService.php';

$userService = new UserService();

Flight::route('GET /users', function () use ($userService) {
    RouteResponder::run(function () use ($userService) {
        return RouteResponder::success($userService->getAll(RouteResponder::currentUser()));
    });
});

Flight::route('GET /users/@id', function ($id) use ($userService) {
    RouteResponder::run(function () use ($userService, $id) {
        return RouteResponder::item($userService->getById($id, RouteResponder::currentUser()));
    });
});

Flight::route('PATCH /users/@id', function ($id) use ($userService) {
    RouteResponder::run(function () use ($userService, $id) {
        return RouteResponder::item(
            $userService->update($id, RouteResponder::requestData(), RouteResponder::currentUser())
        );
    });
});

Flight::route('DELETE /users/@id', function ($id) use ($userService) {
    RouteResponder::run(function () use ($userService, $id) {
        return $userService->delete($id, RouteResponder::currentUser())
            ? RouteResponder::deleted()
            : RouteResponder::notFound();
    });
});
