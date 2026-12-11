# ПР6. API фітнес-трекера (варіант 4)

Точка входу — `api.php`. Таблиця `workouts` (схема: [pr04/schema.sql](../pr04/schema.sql)).
Формат відповіді:

```json
{ "success": true,  "data": ... }
{ "success": false, "error": "...", "fields": { "поле": "помилка" } }
```

## Маршрути

| Метод | URL | Опис | Коди |
|---|---|---|---|
| GET  | `api.php?resource=workouts[&type=Біг]` | список (з фільтром за типом) | 200 |
| GET  | `api.php?resource=workouts&id=N` | один запис | 200, 400, 404 |
| POST | `api.php?resource=workouts` | створення | 201, 400 |
| POST | `api.php?resource=workouts&action=stats[&type=Біг]` | `SUM(calories_burned)` за фільтром | 200, 400 |


## Створення

Тіло — JSON або форма.

| Поле | Правило |
|---|---|
| `type` | рядок, 1–50 символів |
| `duration_min` | ціле, 1–300 |
| `calories_burned` | ціле, 0–10000 |
| `workout_date` | `РРРР-ММ-ДД`, не пізніше сьогодні |

```
POST api.php?resource=workouts
{"type":"Біг","duration_min":35,"calories_burned":380,"workout_date":"2026-12-09"}

201 Created
{"success":true,"data":{"id":6,"type":"Біг","duration_min":35,"calories_burned":380,"workout_date":"2026-12-09"}}
```

Без обов'язкових полів — 400:

```json
{"success":false,"error":"Дані не пройшли перевірку.","fields":{"duration_min":"Тривалість має бути цілим числом від 1 до 300."}}
```

## Дія stats

Фільтр `type` — у URL або в тілі; без нього рахуються всі тренування.

```
POST api.php?resource=workouts&action=stats
{"type":"Біг"}

200 OK
{"success":true,"data":{"filter":{"type":"Біг"},"workouts_count":3,"total_calories":1150,"total_duration_min":105}}
```

## Перевірка

```bash
cd pr06
php -S localhost:8000
bash test.sh > test_output.txt
```

Результат: [test_output.txt](test_output.txt).
