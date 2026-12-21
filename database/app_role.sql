-- Least-privilege login for the web app. Run once, after schema.sql, as the database owner.
-- Replace CHANGE_ME with a long random password; never commit the real one.
CREATE ROLE bsw_app LOGIN PASSWORD 'CHANGE_ME';
GRANT USAGE ON SCHEMA bsw TO bsw_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA bsw TO bsw_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA bsw TO bsw_app;
ALTER ROLE bsw_app SET search_path = bsw, public;
