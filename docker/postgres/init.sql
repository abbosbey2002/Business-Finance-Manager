-- Initial Postgres bootstrap. Runs once when the data volume is empty.
-- Locale + extensions for the finance app.

CREATE EXTENSION IF NOT EXISTS "pg_trgm";
CREATE EXTENSION IF NOT EXISTS "unaccent";
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

ALTER DATABASE app SET timezone TO 'UTC';
