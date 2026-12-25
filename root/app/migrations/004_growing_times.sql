-- How long a plant grows, and when to seed it. A single seed date is a range that ends the day it starts.
ALTER TABLE plants ADD COLUMN duration_days INTEGER;
ALTER TABLE plants ADD COLUMN seed_from TEXT;
ALTER TABLE plants ADD COLUMN seed_until TEXT;
ALTER TABLE plants ADD COLUMN seed_yearly INTEGER NOT NULL DEFAULT 0;

-- Every date a plant was planted. The newest is the season that is growing now.
CREATE TABLE IF NOT EXISTS plantings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  plant_id INTEGER NOT NULL REFERENCES plants(id) ON DELETE CASCADE,
  planted_on TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_plantings_plant_id_planted_on ON plantings(plant_id, planted_on);
