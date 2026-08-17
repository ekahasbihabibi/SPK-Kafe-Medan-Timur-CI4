<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->setAutoRoute(false);

$routes->get('/login', 'Auth::login');
$routes->post('/login/process', 'Auth::process');
$routes->get('/logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/dashboard', 'Dashboard::index');

    $routes->get('/kafe', 'Cafe::index');
    $routes->post('/kafe/simpan', 'Cafe::simpan');
    $routes->post('/kafe/update/(:num)', 'Cafe::update/$1');
    $routes->post('/kafe/delete/(:num)', 'Cafe::delete/$1');

    $routes->get('/menu-kafe', 'CafeMenu::index');
    $routes->post('/menu-kafe/simpan', 'CafeMenu::simpan');
    $routes->post('/menu-kafe/update/(:num)', 'CafeMenu::update/$1');
    $routes->post('/menu-kafe/delete/(:num)', 'CafeMenu::delete/$1');

    $routes->get('/koordinat', 'Coordinate::index');
    $routes->post('/koordinat/update/(:num)', 'Coordinate::update/$1');

    $routes->get('/ulasan', 'Review::index');
    $routes->post('/ulasan/simpan', 'Review::save');

    $routes->get('/admin', 'Admin::index');
    $routes->post('/admin/simpan', 'Admin::simpan');
    $routes->post('/admin/update', 'Admin::update');
    $routes->post('/admin/delete/(:num)', 'Admin::delete/$1');
});

$routes->get('/', 'User::index');
$routes->get('/daftar-menu', 'User::menu');
$routes->get('/peta-kafe', 'User::peta');
$routes->get('/kafe-terdekat', 'User::kafeTerdekat');
$routes->get('/api/kafe', 'User::apiKafe');
$routes->get('/api/kafe/cari', 'User::searchKafe');
$routes->post('/routing/dijkstra', 'RoutingController::dijkstra');

// Alias untuk bookmark lama yang masih menggunakan ejaan "djikstra".
$routes->post('/routing/djikstra', 'RoutingController::dijkstra');
