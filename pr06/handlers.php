<?php
function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok(mixed $data, int $status = 200): never
{
    respond($status, ['success' => true, 'data' => $data]);
}

function fail(int $status, string $error, array $fields = []): never
{
    $payload = ['success' => false, 'error' => $error];
    if ($fields) {
        $payload['fields'] = $fields;
    }
    respond($status, $payload);
}

function methodNotAllowed(array $allowed): never
{
    header('Allow: ' . implode(', ', $allowed));
    fail(405, 'Метод ' . $_SERVER['REQUEST_METHOD'] . ' не підтримується. Дозволено: ' . implode(', ', $allowed) . '.');
}

function parseId(mixed $raw): int
{
    if (!is_string($raw) || !ctype_digit($raw) || (int) $raw < 1) {
        fail(400, 'Некоректний параметр id.', ['id' => 'id має бути додатним цілим числом.']);
    }
    return (int) $raw;
}

// Тіло POST: JSON або звичайна форма
function readInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') === false) {
        return $_POST;
    }

    $raw = file_get_contents('php://input');
    if (trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail(400, 'Тіло запиту не є коректним JSON-об\'єктом.');
    }
    return $data;
}

function field(array $input, string $name): string
{
    $value = $input[$name] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
}

function readTypeFilter(array $input = []): ?string
{
    $type = field($input, 'type');
    if ($type === '') {
        $type = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';
    }
    if (mb_strlen($type) > 50) {
        fail(400, 'Некоректний фільтр.', ['type' => 'Тип тренування не може бути довшим за 50 символів.']);
    }
    return $type === '' ? null : $type;
}

function validateWorkout(array $d): array
{
    $errors = [];

    if ($d['type'] === '') {
        $errors['type'] = 'Вкажіть тип тренування.';
    } elseif (mb_strlen($d['type']) > 50) {
        $errors['type'] = 'Тип тренування не може бути довшим за 50 символів.';
    }

    if (!ctype_digit($d['duration_min']) || (int) $d['duration_min'] < 1 || (int) $d['duration_min'] > 300) {
        $errors['duration_min'] = 'Тривалість має бути цілим числом від 1 до 300.';
    }

    if (!ctype_digit($d['calories_burned']) || (int) $d['calories_burned'] > 10000) {
        $errors['calories_burned'] = 'Калорії мають бути цілим числом від 0 до 10000.';
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $d['workout_date']);
    if ($dateObj === false || $dateObj->format('Y-m-d') !== $d['workout_date']) {
        $errors['workout_date'] = 'Вкажіть коректну дату у форматі РРРР-ММ-ДД.';
    } elseif ($d['workout_date'] > date('Y-m-d')) {
        $errors['workout_date'] = 'Дата не може бути пізнішою за сьогоднішню.';
    }

    return $errors;
}

function formatWorkout(array $r): array
{
    return [
        'id'              => (int) $r['id'],
        'type'            => (string) $r['type'],
        'duration_min'    => (int) $r['duration_min'],
        'calories_burned' => (int) $r['calories_burned'],
        'workout_date'    => (string) $r['workout_date'],
    ];
}

function findWorkoutById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM workouts WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : formatWorkout($row);
}

// GET ?resource=workouts[&type=...]
function listWorkouts(PDO $pdo): never
{
    $type = readTypeFilter();

    if ($type === null) {
        $stmt = $pdo->query('SELECT * FROM workouts ORDER BY workout_date DESC, id DESC');
    } else {
        $stmt = $pdo->prepare('SELECT * FROM workouts WHERE type = :type ORDER BY workout_date DESC, id DESC');
        $stmt->execute([':type' => $type]);
    }

    ok(array_map('formatWorkout', $stmt->fetchAll()));
}

// GET ?resource=workouts&id=N
function getWorkout(PDO $pdo, int $id): never
{
    $workout = findWorkoutById($pdo, $id);
    if ($workout === null) {
        fail(404, "Тренування з id = $id не знайдено.");
    }
    ok($workout);
}

// POST ?resource=workouts
function createWorkout(PDO $pdo): never
{
    $input = readInput();
    $data = [
        'type'            => field($input, 'type'),
        'duration_min'    => field($input, 'duration_min'),
        'calories_burned' => field($input, 'calories_burned'),
        'workout_date'    => field($input, 'workout_date'),
    ];

    $errors = validateWorkout($data);
    if ($errors) {
        fail(400, 'Дані не пройшли перевірку.', $errors);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO workouts (type, duration_min, calories_burned, workout_date)
         VALUES (:type, :duration_min, :calories_burned, :workout_date)'
    );
    $stmt->execute([
        ':type'            => $data['type'],
        ':duration_min'    => (int) $data['duration_min'],
        ':calories_burned' => (int) $data['calories_burned'],
        ':workout_date'    => $data['workout_date'],
    ]);

    $id = (int) $pdo->lastInsertId();
    header('Location: api.php?resource=workouts&id=' . $id);
    ok(findWorkoutById($pdo, $id), 201);
}

function runAction(PDO $pdo, string $action): never
{
    match ($action) {
        'stats' => workoutStats($pdo),
        default => fail(400, 'Невідома дія.', ['action' => 'Підтримується лише action=stats.']),
    };
}

// POST ?resource=workouts&action=stats — SUM(calories_burned) за фільтром type
function workoutStats(PDO $pdo): never
{
    $type = readTypeFilter(readInput());

    $sql = 'SELECT COUNT(*) AS workouts_count,
                   COALESCE(SUM(calories_burned), 0) AS total_calories,
                   COALESCE(SUM(duration_min), 0) AS total_duration_min
            FROM workouts';
    $params = [];
    if ($type !== null) {
        $sql .= ' WHERE type = :type';
        $params[':type'] = $type;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    ok([
        'filter'             => ['type' => $type],
        'workouts_count'     => (int) $row['workouts_count'],
        'total_calories'     => (int) $row['total_calories'],
        'total_duration_min' => (int) $row['total_duration_min'],
    ]);
}
