-- テスト（php artisan test）専用のデータベース。開発用データを消さないために分ける
CREATE DATABASE IF NOT EXISTS laravel_test;
GRANT ALL PRIVILEGES ON laravel_test.* TO 'laravel_user'@'%';
