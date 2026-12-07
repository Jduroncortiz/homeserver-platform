USE home;

ALTER TABLE airco_temphum
  ADD COLUMN IF NOT EXISTS tempOutside DECIMAL(5,2) NULL AFTER humLiving,
  ADD COLUMN IF NOT EXISTS weather VARCHAR(64) NULL AFTER tempOutside;
