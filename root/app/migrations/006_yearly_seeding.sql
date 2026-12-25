-- A task that can be done on any day of a date range. 'yearly' comes back every year, 'range' does not.
ALTER TABLE tasks ADD COLUMN range_from TEXT;
ALTER TABLE tasks ADD COLUMN range_until TEXT;
-- The day this season's range opens. due_date is the day it closes.
ALTER TABLE tasks ADD COLUMN opens_on TEXT;
-- 1 for the seeding task that the app makes from the plant's own seeding dates.
ALTER TABLE tasks ADD COLUMN from_plant INTEGER NOT NULL DEFAULT 0;
-- The seeding task that recorded this planted date, so that reopening it removes the date.
ALTER TABLE plantings ADD COLUMN task_id INTEGER REFERENCES tasks(id) ON DELETE SET NULL;
