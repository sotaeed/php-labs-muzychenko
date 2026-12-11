USE practicum4;

EXPLAIN SELECT * FROM workouts WHERE type = 'Біг';
EXPLAIN SELECT SUM(calories_burned) FROM workouts WHERE type = 'Біг';

CREATE INDEX idx_workouts_type ON workouts (type);

EXPLAIN SELECT * FROM workouts WHERE type = 'Біг';
EXPLAIN SELECT SUM(calories_burned) FROM workouts WHERE type = 'Біг';