<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('customers', 'Customers::index');
$routes->get('api/customers', 'Customers::list');
$routes->post('api/customers', 'Customers::create');

$routes->post('api/members', 'Members::create');       
$routes->get('api/members', 'Members::index');         
$routes->put('api/members/(:num)', 'Members::update/$1');
$routes->delete('api/members/(:num)', 'Members::delete/$1'); 
$routes->post('api/login', 'Members::login');
$routes->get('api/profile', 'Members::profile');




