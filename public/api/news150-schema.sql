CREATE TABLE IF NOT EXISTS bb150_news_reads (
 user_id CHAR(32) NOT NULL,
 notification_id VARCHAR(100) NOT NULL,
 read_at BIGINT NOT NULL,
 PRIMARY KEY(user_id,notification_id),
 FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
