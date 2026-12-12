-- Staging only. Verify no duplicate non-null google_id values and back up before applying.
-- users.google_id is nullable; MariaDB/MySQL unique indexes allow multiple NULLs.
-- Prevents two different accounts from linking the same Google subject.
ALTER TABLE users ADD UNIQUE KEY uq_users_google_id (google_id);
