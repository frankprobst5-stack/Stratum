<?php

declare(strict_types=1);

use Stratum\Modules\Blog\BlogController;

/**
 * @var \Stratum\Core\Router $router
 * @var \Stratum\Core\App $app
 */

$blog = new BlogController($app);

$router->get('/blogs', [$blog, 'index']);

// Literal path registered before the {id}-pattern route below, same
// ordering discipline as every other module's routes.php.
$router->get('/blogs/create', [$blog, 'showCreate']);
$router->post('/blogs/create', [$blog, 'create']);

$router->get('/blogs/{id}', [$blog, 'show']);
