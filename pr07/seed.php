<?php
// Тестові дані
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Запускайте з командного рядка: php seed.php [кількість] [--fresh]\n");
}

require_once __DIR__ . '/db.php';

$count = isset($argv[1]) && ctype_digit($argv[1]) ? (int) $argv[1] : 3000;
$fresh = in_array('--fresh', $argv, true);

$types = [
    'Біг'        => [20, 90, 11],
    'Плавання'   => [30, 90, 9],
    'Йога'       => [30, 90, 4],
    'Велосипед'  => [30, 180, 8],
    'Силове'     => [30, 120, 6],
    'Ходьба'     => [20, 120, 4],
    'Пілатес'    => [30, 60, 5],
    'Бокс'       => [30, 90, 10],
    'Скакалка'   => [10, 40, 12],
    'Гребля'     => [20, 60, 9],
    'Розтяжка'   => [10, 40, 3],
    'Кросфіт'    => [20, 60, 12],
];
$names = array_keys($types);

mt_srand(2026);

if ($fresh) {
    $pdo->exec('TRUNCATE TABLE workouts');
}

$batchSize = 500;
$today = new DateTimeImmutable('today');
$inserted = 0;

$pdo->beginTransaction();
while ($inserted < $count) {
    $n = min($batchSize, $count - $inserted);
    $placeholders = [];
    $params = [];

    for ($i = 0; $i < $n; $i++) {
        $type = $names[mt_rand(0, count($names) - 1)];
        [$minDur, $maxDur, $kcalPerMin] = $types[$type];
        $duration = mt_rand($minDur, min($maxDur, 300));
        $calories = (int) round($duration * $kcalPerMin * mt_rand(80, 120) / 100);
        $date = $today->modify('-' . mt_rand(0, 730) . ' days')->format('Y-m-d');

        $placeholders[] = '(?, ?, ?, ?)';
        array_push($params, $type, $duration, $calories, $date);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO workouts (type, duration_min, calories_burned, workout_date) VALUES '
        . implode(', ', $placeholders)
    );
    $stmt->execute($params);
    $inserted += $n;
}
$pdo->commit();

require_once __DIR__ . '/cache.php';
Cache::clear();

$total = (int) $pdo->query('SELECT COUNT(*) FROM workouts')->fetchColumn();
echo "Додано записів: $inserted. Усього в таблиці: $total.\n";
