<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/db.php';

    $q = trim($_GET['q'] ?? '');

    if ($q === '') {
        $stmt = $pdo->query('SELECT * FROM workouts ORDER BY workout_date DESC, id DESC');
    } else {
        $pattern = '%' . addcslashes($q, '!%_') . '%';
        $stmt = $pdo->prepare(
            "SELECT * FROM workouts WHERE type LIKE :q ESCAPE '!' ORDER BY workout_date DESC, id DESC"
        );
        $stmt->execute([':q' => $pattern]);
    }

    $rows = array_map(static fn(array $r): array => [
        'id'              => (int) $r['id'],
        'type'            => (string) $r['type'],
        'duration_min'    => (int) $r['duration_min'],
        'calories_burned' => (int) $r['calories_burned'],
        'workout_date'    => (string) $r['workout_date'],
    ], $stmt->fetchAll());

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка бази даних.'], JSON_UNESCAPED_UNICODE);
}
