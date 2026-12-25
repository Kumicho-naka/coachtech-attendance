# COACHTECH 勤怠管理アプリ

出退勤・休憩の打刻から、勤怠の修正申請、管理者による承認までを行うWebアプリです（プログラミングスクールの模擬案件として制作）。

## 使用技術

| 分類 | 技術 |
|---|---|
| 言語・フレームワーク | PHP 8.1 / Laravel 8 |
| 認証 | Laravel Fortify（会員登録・ログイン・メール認証） |
| データベース | MySQL 8.0 |
| Webサーバー | nginx 1.21 |
| 開発環境 | Docker Compose / phpMyAdmin / Mailpit（開発用メール受信箱） |
| テスト | PHPUnit 9 |

## 機能一覧

### 一般ユーザー

| 機能 | 内容 |
|---|---|
| 会員登録・メール認証 | 認証が完了するまで勤怠機能は利用できません |
| 打刻 | 出勤・休憩入・休憩戻・退勤（休憩は1日に何度でも可能） |
| 勤怠一覧 | 月ごとの出退勤・休憩・勤務時間を表示 |
| 修正申請 | 勤怠詳細から出退勤・休憩の修正を申請（承認待ちの間は再申請不可） |
| 申請一覧 | 承認待ち・承認済みの申請を表示 |

### 管理者

| 機能 | 内容 |
|---|---|
| 日次勤怠一覧 | 日ごとに全スタッフの勤怠を表示 |
| 勤怠の直接修正 | 出退勤・休憩・備考を修正 |
| スタッフ一覧・月次勤怠 | スタッフごとの月次勤怠を表示し、CSVで出力 |
| 修正申請の承認 | 申請内容を確認して承認すると、勤怠に反映 |

## 起動手順

Docker（Docker Composeを含む）が必要です。80・8080・8025番ポートを使用します。

1. リポジトリを取得して、コンテナを起動します。

   ```bash
   git clone https://github.com/Kumicho-naka/coachtech-attendance.git
   cd coachtech-attendance
   docker compose up -d --build
   ```

2. アプリを初期設定します。`.env` はそのままで動作します。

   ```bash
   docker compose exec php composer install
   docker compose exec php cp .env.example .env
   docker compose exec php php artisan key:generate
   docker compose exec php chmod -R 777 storage bootstrap/cache
   docker compose exec php php artisan migrate --seed
   ```

3. ブラウザで開きます。

   | 画面 | URL |
   |---|---|
   | 一般ユーザー ログイン | http://localhost/login |
   | 管理者 ログイン | http://localhost/admin/login |
   | メール受信箱（Mailpit） | http://localhost:8025 |
   | phpMyAdmin | http://localhost:8080 |

会員登録時の認証メールはMailpitに届きます。外部には送信されません。

### 動作確認用アカウント

パスワードはすべて `password123` です（開発用の初期データ）。

| 種別 | メールアドレス |
|---|---|
| 管理者 | admin@example.com |
| 一般ユーザー | yamada@example.com / sato@example.com / suzuki@example.com |

## テスト方法

```bash
docker compose exec php php artisan test
```

テスト専用のデータベース `laravel_test` を使うため、開発用のデータは消えません。

以前のバージョンから使っている環境では `laravel_test` がまだないため、最初に一度だけ次を実行してください。

```bash
docker compose exec mysql sh -c 'mysql -uroot -proot < /docker-entrypoint-initdb.d/01_create_test_database.sql'
```

## ER図

![ER図](docs/erd.png)

## 未実装・既知の課題

- **サポートが終了したバージョンを使用しています。** Laravel 8は2023年1月、PHP 8.1は2025年12月、MySQL 8.0は2026年4月にサポートが終了しています。模擬案件として制作した時の構成を維持しています。実際に運用する場合はバージョンアップが必要です。
- 日付をまたぐ勤務には対応していません。0時を過ぎると前日の退勤を打刻できず、24時以降の時刻も記録できません。
- 打刻のない日は勤怠詳細を開けないため、修正申請もできません。
- 修正申請の却下・取り消しはできません。
- 休憩同士の時間の重なりはチェックしていません。
- 管理者も一般ユーザー用のログイン画面からログインし、打刻できます。
- メールサーバーに接続できないと、会員登録時にエラー画面が表示されます（ユーザーは登録されます）。
- パスワードの再設定機能はありません。
