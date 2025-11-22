<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/src/Response.php';
require_once __DIR__ . '/src/Router.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Validator.php';
require_once __DIR__ . '/src/Http.php';
require_once __DIR__ . '/src/UserService.php';
require_once __DIR__ . '/src/TaskService.php';
require_once __DIR__ . '/src/LeaveService.php';

use App\Database;
use App\Router;
use App\UserService;
use App\TaskService;
use App\LeaveService;

$database = new Database();
$router = new Router();
$userService = new UserService($database);
$taskService = new TaskService($database);
$leaveService = new LeaveService($database);

return [
    'database' => $database,
    'router' => $router,
    'services' => [
        'users' => $userService,
        'tasks' => $taskService,
        'leaves' => $leaveService,
    ],
];
