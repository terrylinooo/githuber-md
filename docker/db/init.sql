-- Separate database for the PHPUnit integration suite. It is wiped on every run.
CREATE DATABASE IF NOT EXISTS wordpress_test;
GRANT ALL PRIVILEGES ON wordpress_test.* TO 'wp_user'@'%';
FLUSH PRIVILEGES;
