<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Landing page
$routes->get('/', 'LandingController::index');

// Live streams
$routes->get('streams', 'StreamController::index');
$routes->get('streams/(:segment)', 'StreamController::watch/$1');

// Video on demand
$routes->get('vod', 'VodController::index');
$routes->get('vod/(:segment)', 'VodController::watch/$1');

// Creator Studio (go live / upload VODs). Every POST is protected with CSRF.
$routes->get('creator', 'CreatorController::index');
$routes->group('creator', ['filter' => 'csrf'], static function ($routes) {
    $routes->post('channel', 'CreatorController::createChannel');
    $routes->post('signin', 'CreatorController::signIn');
    $routes->post('signout', 'CreatorController::signOut');
    $routes->post('live', 'CreatorController::saveLive');
    $routes->post('restream', 'CreatorController::saveRestream');
    $routes->post('regenerate-key', 'CreatorController::regenerateKey');
    $routes->post('upload', 'CreatorController::upload');
    $routes->post('vod/(:segment)/delete', 'CreatorController::deleteVod/$1');
});

// Page meant to be used as an OBS "Browser source" (transparent graphics)
$routes->get('overlay/(:segment)', 'OverlayController::show/$1');

// Small JSON API (used by the pages themselves and by the OBS overlay)
$routes->group('api', static function ($routes) {
    $routes->get('live', 'ApiController::live');
    $routes->get('vods', 'ApiController::vods');
    $routes->get('vods/(:segment)/status', 'ApiController::vodStatus/$1');
    $routes->get('channels/(:segment)', 'ApiController::channel/$1');
    $routes->get('chat/(:segment)', 'ApiController::chatList/$1');
    $routes->post('chat/(:segment)', 'ApiController::chatPost/$1');
});

// Called by nginx-rtmp (never by browsers). The last segment is a shared secret.
$routes->post('streaming/on-publish/(:segment)', 'StreamingHookController::onPublish/$1');
$routes->post('streaming/on-record-done/(:segment)', 'StreamingHookController::onRecordDone/$1');
