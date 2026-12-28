-- 兩套網站各用一個資料庫（僅限本機開發）
CREATE DATABASE IF NOT EXISTS hechuan CHARACTER SET utf8mb4;
CREATE DATABASE IF NOT EXISTS chengyuan CHARACTER SET utf8mb4;
GRANT ALL ON hechuan.* TO 'wp'@'%';
GRANT ALL ON chengyuan.* TO 'wp'@'%';
