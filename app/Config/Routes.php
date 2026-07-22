<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Dashboard::index');

// Authentication routes
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::authenticate');
$routes->get('logout', 'Auth::logout');

// Dashboard route
$routes->get('dashboard', 'Dashboard::index');

// Product CRUD routes
$routes->get('data-barang', 'Product::index');
$routes->post('data-barang/store', 'Product::store');
$routes->post('data-barang/update/(:num)', 'Product::update/$1');
$routes->get('data-barang/delete/(:num)', 'Product::delete/$1');
$routes->get('data-barang/activate/(:num)', 'Product::activate/$1');

// Sales routes
$routes->get('data-penjualan', 'Sale::index');
$routes->post('data-penjualan/store', 'Sale::store');
$routes->get('data-penjualan/details/(:num)', 'Sale::details/$1');
$routes->get('data-penjualan/generate-mock', 'Sale::generateMockData');

// Procurement routes
$routes->get('data-pengadaan', 'Procurement::index');
$routes->post('data-pengadaan/store', 'Procurement::store');

// SVR Prediction routes
$routes->get('data-prediksi', 'Prediction::index');
$routes->get('data-prediksi/history/(:num)', 'Prediction::getSalesHistory/$1');
$routes->post('data-prediksi/proses', 'Prediction::process');
$routes->get('data-prediksi/hasil', 'Prediction::result');
$routes->get('data-prediksi/hasil-batch', 'Prediction::resultBatch');
$routes->get('data-prediksi/mape', 'Prediction::mape');
$routes->get('data-prediksi/detail/(:num)', 'Prediction::detail/$1');
