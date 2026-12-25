-- One row, written when first-time setup finishes. No row means setup is still to do.
CREATE TABLE IF NOT EXISTS preferences (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  location_name TEXT NOT NULL,
  latitude REAL NOT NULL CHECK (latitude BETWEEN -90 AND 90),
  longitude REAL NOT NULL CHECK (longitude BETWEEN -180 AND 180),
  units TEXT NOT NULL CHECK (units IN ('imperial', 'metric')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- The last good forecast, and when we last asked. Times are Unix seconds.
CREATE TABLE IF NOT EXISTS weather_cache (
  cache_key TEXT PRIMARY KEY,
  payload TEXT,
  fetched_at INTEGER,
  attempted_at INTEGER NOT NULL
);
