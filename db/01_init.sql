-- Run as postgres superuser: psql -v dbuser=mziki -v dbpass=... -v dbname=mziki -f 01_init.sql
SELECT format('CREATE ROLE %I LOGIN PASSWORD %L', :'dbuser', :'dbpass') \gexec
SELECT format('CREATE DATABASE %I OWNER %I ENCODING ''UTF8''', :'dbname', :'dbuser')
 WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = :'dbname') \gexec
\connect :dbname
CREATE EXTENSION IF NOT EXISTS pgcrypto;   -- gen_random_uuid()
CREATE EXTENSION IF NOT EXISTS pg_trgm;    -- fuzzy search on titles/names
CREATE EXTENSION IF NOT EXISTS unaccent;   -- accent-insensitive full-text search
GRANT ALL ON SCHEMA public TO :"dbuser";
