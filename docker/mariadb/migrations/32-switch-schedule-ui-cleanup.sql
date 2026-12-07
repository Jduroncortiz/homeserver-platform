USE home;

-- One-shot switch schedules should not stay visible forever after their time
-- has passed. The runtime scheduler also disables executed rows; this cleanup
-- handles stale rows left by earlier builds where the scheduler did not execute
-- correctly.
UPDATE switch_schedule
SET enabled = 0
WHERE enabled = 1
  AND starting_time < NOW();
