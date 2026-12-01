<?php

$router->get('/', 'index.php');

$router->get('/api/state', 'api/state.php');
$router->post('/api/initialise', 'api/initialise.php');
$router->post('/api/withdraw', 'api/withdraw.php');
