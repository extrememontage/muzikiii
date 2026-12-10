ALTER TABLE users ADD COLUMN phone varchar(30), ADD COLUMN sessions_valid_after timestamptz
-- //
CREATE TABLE user_presence (
  user_id uuid PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE, last_seen_at timestamptz NOT NULL
)
-- //
CREATE INDEX presence_seen ON user_presence (last_seen_at)
-- //
CREATE TABLE user_avatars (
  user_id uuid PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE, mime_type varchar(40) NOT NULL, file_data bytea NOT NULL, checksum char(64) NOT NULL,
  updated_at timestamptz NOT NULL DEFAULT now()
)
