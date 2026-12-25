-- When a task happens. 'once' uses only due_date; the other schedules work out due_date and ends_on from these columns.
-- A repeating task is one open row plus a completed row for each time it was done, tied together by series_id.
ALTER TABLE tasks ADD COLUMN schedule TEXT NOT NULL DEFAULT 'once';
ALTER TABLE tasks ADD COLUMN series_id INTEGER;
-- The day a repeating schedule was set up. Dates before it are never due.
ALTER TABLE tasks ADD COLUMN created_on TEXT;
-- The day the schedule counts from. NULL counts from the plant's newest planted date.
ALTER TABLE tasks ADD COLUMN starts_on TEXT;
ALTER TABLE tasks ADD COLUMN start_offset_days INTEGER NOT NULL DEFAULT 0;
ALTER TABLE tasks ADD COLUMN interval_days INTEGER;
-- 'done' counts the interval from when the task was last done, 'schedule' keeps the dates fixed.
ALTER TABLE tasks ADD COLUMN interval_from TEXT NOT NULL DEFAULT 'done';
-- NULL uses the plant's own duration.
ALTER TABLE tasks ADD COLUMN duration_days INTEGER;
ALTER TABLE tasks ADD COLUMN end_offset_days INTEGER NOT NULL DEFAULT 0;
-- Worked out from the columns above: the planting this row belongs to, its due date in days since then, and the last day.
ALTER TABLE tasks ADD COLUMN planting_id INTEGER REFERENCES plantings(id) ON DELETE SET NULL;
ALTER TABLE tasks ADD COLUMN due_day INTEGER;
ALTER TABLE tasks ADD COLUMN ends_on TEXT;

CREATE INDEX IF NOT EXISTS idx_tasks_series_id ON tasks(series_id);
