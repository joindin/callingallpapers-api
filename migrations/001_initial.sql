-- Portable SQL (SQLite, MySQL/MariaDB, PostgreSQL).
-- CfP and event dates are local wall-clock time in the CfP's timezone
-- (column timezone), split into date (YYYY-MM-DD) and time (HH:MM).
-- They are never converted to UTC: timezone rules may change before the
-- date is reached. last_update is a past moment and stored in UTC
-- (ISO 8601). tags and source are comma-separated lists.

CREATE TABLE cfp (
    hash              VARCHAR(40) PRIMARY KEY,
    name              TEXT NOT NULL,
    uri               TEXT NOT NULL,
    event_uri         TEXT NOT NULL,
    icon_uri          TEXT,
    description       TEXT,
    location          TEXT,
    latitude          DOUBLE PRECISION,
    longitude         DOUBLE PRECISION,
    timezone          VARCHAR(64) NOT NULL,
    cfp_start_date    VARCHAR(16) NOT NULL,
    cfp_start_time    VARCHAR(8) NOT NULL,
    cfp_end_date      VARCHAR(16) NOT NULL,
    cfp_end_time      VARCHAR(8) NOT NULL,
    event_start_date  VARCHAR(16) NOT NULL,
    event_start_time  VARCHAR(8) NOT NULL,
    event_end_date    VARCHAR(16) NOT NULL,
    event_end_time    VARCHAR(8) NOT NULL,
    tags              TEXT NOT NULL,
    source            TEXT NOT NULL,
    last_update       VARCHAR(32) NOT NULL
);

CREATE TABLE api_user (
    token             VARCHAR(255) PRIMARY KEY,
    name              VARCHAR(255) NOT NULL
);
