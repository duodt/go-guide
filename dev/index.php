<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once __DIR__ . '/App/Core/bootstrap.php';

use App\Core\Router;

$router = new Router();

$router->get('/profile', [App\Features\Profile\ProfileController::class, 'show']);

$router->dispatch($_SERVER['REQUEST_URI']);