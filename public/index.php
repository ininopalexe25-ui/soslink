<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$GLOBALS['app'] = $app;

App\Core\Router::dispatch($routes);
