-- When a plant was watered or fertilized by tasks that were deleted since. Reopening a later task goes back to these dates.
CREATE TABLE IF NOT EXISTS care_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  plant_id INTEGER NOT NULL REFERENCES plants(id) ON DELETE CASCADE,
  task_type TEXT NOT NULL,
  done_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_care_history_plant_id ON care_history(plant_id);
