#!/usr/bin/env bash
# Перевірка всіх маршрутів API: bash test.sh [адреса api.php]

API="${1:-http://localhost:8000/api.php}"
TODAY=$(date +%F)

run() {
    echo "================================================================"
    echo "\$ curl -i $*"
    echo "----------------------------------------------------------------"
    curl -s -i "$@"
    echo
}

# 1. GET список (200)
run "$API?resource=workouts"

# 2. GET список із фільтром за типом (200)
run -G "$API" --data-urlencode "resource=workouts" --data-urlencode "type=Біг"

# 3. GET один запис (200)
run "$API?resource=workouts&id=1"

# 4. GET неіснуючий id (404)
run "$API?resource=workouts&id=999999"

# 5. GET некоректний id (400)
run "$API?resource=workouts&id=abc"

# 6. POST створення, JSON-тіло (201)
run -X POST "$API?resource=workouts" -H "Content-Type: application/json" \
    -d "{\"type\":\"Біг\",\"duration_min\":35,\"calories_burned\":380,\"workout_date\":\"$TODAY\"}"

# 7. POST створення, звичайна форма (201)
run -X POST "$API?resource=workouts" \
    --data-urlencode "type=Йога" -d "duration_min=50" -d "calories_burned=150" -d "workout_date=$TODAY"

# 8. POST без обов'язкових полів (400 + fields)
run -X POST "$API?resource=workouts" -H "Content-Type: application/json" -d '{"type":"Біг"}'

# 9. POST некоректний JSON (400)
run -X POST "$API?resource=workouts" -H "Content-Type: application/json" -d '{"type": '

# 10. POST доменна дія stats без фільтра (200)
run -X POST "$API?resource=workouts&action=stats"

# 11. POST доменна дія stats з фільтром за типом (200)
run -X POST "$API?resource=workouts&action=stats" -H "Content-Type: application/json" -d '{"type":"Біг"}'

# 12. POST невідома дія (400)
run -X POST "$API?resource=workouts&action=delete_all"

# 13. Непідтримуваний метод (405 + заголовок Allow)
run -X DELETE "$API?resource=workouts&id=1"

# 14. POST на конкретний id (405, для цієї адреси дозволено лише GET)
run -X POST "$API?resource=workouts&id=1"

# 15. Невідомий ресурс (404)
run "$API?resource=users"
