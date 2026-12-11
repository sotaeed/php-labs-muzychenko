#!/usr/bin/env bash
# Профілювання + ab -n 200 -c 20: bash bench.sh naive|opt [адреса api.php]

MODE="${1:-opt}"
API="${2:-http://localhost:8000/api.php}"

URL="$API?resource=workouts"
[ "$MODE" = "naive" ] && URL="$URL&naive=1"

echo "### Режим: $MODE   URL: $URL"
echo
echo "--- Профілювання: 3 послідовні запити (заголовки X-*) ---"
for i in 1 2 3; do
    curl -s -o /dev/null -D - "$URL" | tr -d '\r' | grep -E '^X-(Exec|Peak|SQL|Cache)' | paste -sd ' ' -
done
echo
echo "--- ab -n 200 -c 20 ---"
ab -n 200 -c 20 "$URL" 2>&1 | grep -E 'Complete requests|Failed requests|Non-2xx|Requests per second|Time per request|Document Length'
