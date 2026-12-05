<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

function respond(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Дозволено лише метод POST.']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$type     = trim((string) ($input['type'] ?? ''));
$duration = trim((string) ($input['duration_min'] ?? ''));
$calories = trim((string) ($input['calories_burned'] ?? ''));
$date     = trim((string) ($input['workout_date'] ?? ''));
$errors = [];

if ($type === '') {
    $errors['type'] = 'Вкажіть тип тренування.';
} elseif (!preg_match('/^.{1,50}$/us', $type)) {
    $errors['type'] = 'Тип тренування не може бути довшим за 50 символів.';
}

if (!ctype_digit($duration) || (int) $duration < 1 || (int) $duration > 300) {
    $errors['duration_min'] = 'Тривалість має бути цілим числом від 1 до 300.';
}

if (!ctype_digit($calories)) {
    $errors['calories_burned'] = 'Калорії мають бути цілим невід\'ємним числом.';
}

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
if ($dateObj === false || $dateObj->format('Y-m-d') !== $date) {
    $errors['workout_date'] = 'Вкажіть коректну дату.';
} elseif ($date > date('Y-m-d')) {
    $errors['workout_date'] = 'Дата не може бути пізнішою за сьогоднішню.';
}

if ($errors) {
    respond(422, ['errors' => $errors]);
}

try {
    require_once __DIR__ . '/db.php';

    $stmt = $pdo->prepare(
        'INSERT INTO workouts (type, duration_min, calories_burned, workout_date)
         VALUES (:type, :duration_min, :calories_burned, :workout_date)'
    );
    $stmt->execute([
        ':type'            => $type,
        ':duration_min'    => (int) $duration,
        ':calories_burned' => (int) $calories,
        ':workout_date'    => $date,
    ]);

    respond(201, [
        'id'              => (int) $pdo->lastInsertId(),
        'type'            => $type,
        'duration_min'    => (int) $duration,
        'calories_burned' => (int) $calories,
        'workout_date'    => $date,
    ]);
} catch (PDOException $e) {
    respond(500, ['error' => 'Помилка бази даних. Запис не додано.']);
}
