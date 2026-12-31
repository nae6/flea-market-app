# Flea Market App

[![CI](https://github.com/nae6/flea-market-app/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/nae6/flea-market-app/actions/workflows/ci.yml)

Laravelで作成したフリマアプリです。
ユーザー登録・ログイン機能・メール認証機能を備え、商品出品・購入ができるシンプルなマーケットプレイスを想定しています。

---

## 概要

- ユーザーは商品一覧と商品詳細画面を見ることができ、一覧画面では検索をかけることができます
- 会員はプロフィールの登録やコメントの登録,お気に入りの登録ができます
- 会員はマイページで出品した商品と購入した商品を確認できます
- 会員は商品を出品できます
- 会員は商品一覧から商品を購入できます
- 購入済みの商品は再購入できない仕様です

---

## 使用技術

- PHP: 8.4系
- Laravel: 12.78.0
- DB: MySQL
- MySQL: 8.4（LTS）
- nginx: 1.30.9
- View: Blade
- Docker / Docker Compose
- Stripe（stripe-php: v21.3.3 / Laravel Cashier: v16.12.0）
- Livewire: 4.4.14
- Mailpit: v1.35.1（開発用のメール確認）

---

## 主な機能

- ユーザー登録 / ログイン / メール認証
- プロフィール登録
- 画像アップロード機能
- 商品一覧表示 / 商品詳細表示
- 商品出品
- 商品購入（決済:stripe）
- 商品名の部分一致検索

---

## ER図

### テーブル設計（抜粋）

- users
- items
- categories
- category_item
- conditions
- comments
- favorites
- orders
- profiles

---

![ER Diagram](er/er_diagram.png)

---

## 環境構築

### 1. リポジトリをクローン

```bash
git clone https://github.com/nae6/flea-market-app.git
cd flea-market-app
```

### 2. Docker用の環境変数ファイルを作成

MySQLは、リポジトリ直下の `.env`（gitignore対象）で管理しています。

```bash
cp .env.example .env
```

- 生成された `.env` の `MYSQL_ROOT_PASSWORD` / `MYSQL_PASSWORD` を任意の値に書き換えてください
- ここで設定した `MYSQL_DATABASE` / `MYSQL_USER` / `MYSQL_PASSWORD` は、後述の `src/.env` の `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` と一致させる必要があります

### 3. Dockerビルド

```bash
docker compose up -d --build
```

### 4. Laravel環境構築

#### 1. PHPコンテナに入る

```bash
docker compose exec php bash
```

#### 2. Laravelパッケージのインストール

```bash
composer install
```

#### 3. .env作成

PHPコンテナ内（`src/`）で、Laravelアプリ用の `.env` を作成します。

```bash
cp .env.example .env
php artisan key:generate
```

- 必要な環境変数を設定してください（`DB_PASSWORD` はリポジトリ直下の `.env` で設定した `MYSQL_PASSWORD` と同じ値にしてください）

DB_CONNECTION=mysql  
DB_HOST=mysql  
DB_PORT=3306  
DB_DATABASE=laravel_flea_market_db  
DB_USERNAME=laravel_flea_market_user  
DB_PASSWORD=（手順2で設定した MYSQL_PASSWORD と同じ値）  

MAIL_MAILER=smtp  
MAIL_HOST=mailpit  
MAIL_PORT=1025  

- Stripe APIキー（各自取得後、.envへ記載してください）

StripeのAPIキーは以下から取得できます  
<https://dashboard.stripe.com/test/apikeys>  
※「Viewing test data」をONにして取得してください

- 設定後はキャッシュをクリアしてください

```bash
php artisan config:clear
```

#### 4. データベース初期化

```bash
php artisan migrate
php artisan db:seed
```

#### 5. ストレージリンクの作成

```bash
php artisan storage:link
```

### 5. 開発環境のURL

- アプリ: <http://localhost/>
- Mailpit（送信メールの確認）: <http://localhost:8025/>

### MySQL 8.0 の環境から更新する場合

MySQL 8.0 で作ったデータは使わず、作り直してください（開発用のデータはシーダーで戻せます）。

```bash
docker compose down --remove-orphans
rm -rf docker/mysql/data
docker compose build --pull
docker compose up -d
docker compose exec php php artisan migrate:fresh --seed
```

`src/.env` の `MAIL_HOST` も `mailhog` から `mailpit` に変更してください。

---

## テストユーザー

動作確認用のユーザーです。

### testmomoko（機能確認用ユーザー）

- email: <testmomoko@example.com>
- password: testmomoko

このユーザーには以下のテストデータを設定しています。

- 出品商品
- お気に入り登録
- 購入履歴

お気に入り一覧や購入履歴の確認に使用できます。

---

### testtarou

- email: <testtarou@example.com>
- password: testtarou

出品商品のみ設定しています。

---

## 動作確認方法

1. testmomokoでログイン
2. マイページで購入履歴を確認
3. お気に入り一覧を確認
4. 商品一覧で出品商品を確認

---

## 工夫した点

- Fortifyを用いた認証機能
- FormRequestによるバリデーションの分離
- Eloquentのリレーション・Scopeの活用
- 可読性を意識したController設計
- Livewireを用いた、支払い方法選択を即時画面に反映する非同期UIの実装

---

## 苦労した点

- データ整合性を保つテーブル設計
- タブ切り替えによる表示内容の切り替え
- stripeを利用した支払い処理

---

## 今後の改善予定

- Livewireを用いたアップロード画像の即時反映の実装
- try-catch構文を用いたエラーへの対応
- エラーページのカスタム
