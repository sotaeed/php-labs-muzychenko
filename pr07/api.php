<?php
// API з ПР6 + профілювання, індекс, усунення N+1, кеш. Звіт — README.md
// &naive=1 вмикає початкову версію для вимірів «до»
define('REQUEST_START', microtime(true));

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/handlers.php';

$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id       = $_GET['id'] ?? null;
$action   = $_GET['action'] ?? null;

if ($resource !== 'workouts') {
    fail(404, 'Невідомий ресурс. Доступний ресурс: workouts.');
}

try {
    require_once __DIR__ . '/db.php';

    match (true) {
        $method === 'GET' && $id === null                     => listWorkouts($pdo),
        $method === 'GET'                                     => getWorkout($pdo, parseId($id)),
        $method === 'POST' && $id === null && $action === null => createWorkout($pdo),
        $method === 'POST' && $id === null                    => runAction($pdo, is_string($action) ? $action : ''),
        $method === 'POST'                                    => methodNotAllowed(['GET']),
        default                                               => methodNotAllowed($id === null ? ['GET', 'POST'] : ['GET']),
    };
} catch (PDOException $e) {
    error_log('API DB error: ' . $e->getMessage());
    fail(500, 'Помилка бази даних.');
}
