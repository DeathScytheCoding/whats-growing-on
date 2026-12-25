-- One row, written when notifications are set up. No row means there is nowhere to send them.
CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  server TEXT NOT NULL,
  topic TEXT NOT NULL,
  token TEXT,
  -- The address of this app, which opens when the message is tapped.
  app_url TEXT,
  daily INTEGER NOT NULL DEFAULT 1,
  -- HH:MM in the container's time zone.
  send_at TEXT NOT NULL,
  -- The first day to send a list, so that a time that has already passed today waits for tomorrow.
  starts_on TEXT NOT NULL,
  -- The last day whose list is finished, because it was sent or had nothing in it.
  finished_on TEXT,
  -- When sending last failed, in Unix seconds. NULL when it did not.
  failed_at INTEGER
);
