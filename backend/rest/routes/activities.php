<?php
require_once __DIR__ . '/RouteResponder.php';
require_once __DIR__ . '/../services/ActivityService.php';

$activityService = new ActivityService();

Flight::route('GET /activities', function () use ($activityService) {
    RouteResponder::run(function () use ($activityService) {
        return RouteResponder::success($activityService->getAll(RouteResponder::currentUser()));
    });
});

Flight::route('GET /activities/@id', function ($id) use ($activityService) {
    RouteResponder::run(function () use ($activityService, $id) {
        return RouteResponder::item($activityService->getById($id, RouteResponder::currentUser()));
    });
});

Flight::route('POST /activities', function () use ($activityService) {
    RouteResponder::run(function () use ($activityService) {
        return RouteResponder::success(
            $activityService->create(RouteResponder::requestData(), RouteResponder::currentUser()),
            201
        );
    });
});

Flight::route('PATCH /activities/@id', function ($id) use ($activityService) {
    RouteResponder::run(function () use ($activityService, $id) {
        return RouteResponder::item(
            $activityService->update($id, RouteResponder::requestData(), RouteResponder::currentUser())
        );
    });
});

Flight::route('DELETE /activities/@id', function ($id) use ($activityService) {
    RouteResponder::run(function () use ($activityService, $id) {
        return $activityService->delete($id, RouteResponder::currentUser())
            ? RouteResponder::deleted()
            : RouteResponder::notFound();
    });
});
