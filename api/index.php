<?php

declare(strict_types=1);

use App\Auth;
use App\Http;
use App\Response;
use App\TaskService;
use App\LeaveService;
use App\Validator;

$container = require __DIR__ . '/bootstrap.php';

$router = $container['router'];
$database = $container['database'];
$services = $container['services'];
$userService = $services['users'];
$taskService = $services['tasks'];
$leaveService = $services['leaves'];

$router->post('/api/auth/register', function () use ($userService) {
    $payload = Http::jsonInput();
    $user = $userService->register($payload);
    Auth::login($user);

    Response::json([
        'message' => 'Registration successful',
        'user' => $user,
    ]);
});

$router->post('/api/auth/login', function () use ($userService) {
    $payload = Http::jsonInput();
    Validator::requireFields($payload, ['email', 'password', 'role']);

    $role = $payload['role'] === 'admin' ? 'admin' : 'user';
    $user = $userService->findByEmail($payload['email'], $role);

    if (!$user || !password_verify($payload['password'], $user['password_hash'])) {
        Response::json([
            'message' => 'Invalid credentials',
        ], 401);
    }

    unset($user['password_hash']);
    $user['role'] = $role;
    Auth::login($user);

    Response::json([
        'message' => 'Login successful',
        'user' => $user,
    ]);
});

$router->post('/api/auth/logout', function () {
    Auth::logout();
    Response::json(['message' => 'Logged out']);
});

$router->get('/api/profile', function () {
    if (!Auth::check()) {
        Response::json([
            'authenticated' => false,
        ]);
    }

    Response::json([
        'authenticated' => true,
        'user' => Auth::user(),
    ]);
});

$router->get('/api/meta', function () use ($taskService, $leaveService) {
    Response::json([
        'taskStatuses' => TaskService::STATUSES,
        'taskPriorities' => TaskService::PRIORITIES,
        'leaveStatuses' => LeaveService::STATUSES,
    ]);
});

$router->get('/api/users', function () use ($userService) {
    Auth::requireRole(['admin']);
    Response::json([
        'users' => $userService->listAssignable(),
    ]);
});

$router->get('/api/tasks', function () use ($taskService) {
    $user = Auth::requireRole(['user', 'admin']);
    $tasks = $user['role'] === 'admin'
        ? $taskService->listAll()
        : $taskService->listForUser((int) $user['id']);

    Response::json(['tasks' => $tasks]);
});

$router->post('/api/tasks', function () use ($taskService) {
    Auth::requireRole(['admin']);
    $payload = Http::jsonInput();
    $task = $taskService->create($payload);

    Response::json([
        'message' => 'Task created',
        'task' => $task,
    ], 201);
});

$router->put('/api/tasks/{id}', function (array $params) use ($taskService) {
    Auth::requireRole(['admin']);
    $payload = Http::jsonInput();
    $task = $taskService->update((int) $params['id'], $payload);

    Response::json([
        'message' => 'Task updated',
        'task' => $task,
    ]);
});

$router->patch('/api/tasks/{id}/status', function (array $params) use ($taskService) {
    $user = Auth::requireRole(['user', 'admin']);
    $payload = Http::jsonInput();
    Validator::requireFields($payload, ['status']);

    $task = $taskService->updateStatus((int) $params['id'], $payload['status'], $user);

    Response::json([
        'message' => 'Status updated',
        'task' => $task,
    ]);
});

$router->delete('/api/tasks/{id}', function (array $params) use ($taskService) {
    Auth::requireRole(['admin']);
    $taskService->delete((int) $params['id']);
    Response::json(['message' => 'Task removed']);
});

$router->get('/api/leaves', function () use ($leaveService) {
    $user = Auth::requireRole(['user', 'admin']);
    $leaves = $user['role'] === 'admin'
        ? $leaveService->listAll()
        : $leaveService->listForUser((int) $user['id']);

    Response::json(['leaves' => $leaves]);
});

$router->post('/api/leaves', function () use ($leaveService) {
    $user = Auth::requireRole(['user']);
    $payload = Http::jsonInput();
    $leave = $leaveService->create((int) $user['id'], $payload);

    Response::json([
        'message' => 'Leave request submitted',
        'leave' => $leave,
    ], 201);
});

$router->patch('/api/leaves/{id}', function (array $params) use ($leaveService) {
    Auth::requireRole(['admin']);
    $payload = Http::jsonInput();
    Validator::requireFields($payload, ['status']);

    $leave = $leaveService->updateStatus((int) $params['id'], $payload['status']);

    Response::json([
        'message' => 'Leave status updated',
        'leave' => $leave,
    ]);
});

$router->dispatch($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
