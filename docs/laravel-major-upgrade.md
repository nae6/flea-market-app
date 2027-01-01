# Laravel メジャーバージョン更新手順書

## 1. 目的

本手順書は、Laravel のメジャーバージョン（例：12 → 13）を、影響調査・更新・検証・記録まで再現可能な方法で更新することを目的とする。

メジャー更新では、互換性のない変更（Breaking Changes）が入る。`composer.json` の数字を変えるだけで終わらせず、公式の Upgrade Guide の各項目がアプリに影響するかを調べ、調べた結果を記録してから更新する。

## 2. 対象範囲

- Laravel フレームワーク（`laravel/framework`）のメジャー更新
- それに合わせて必要になる依存パッケージの更新（`laravel/tinker`、`phpunit/phpunit` など）
- Laravel 公式パッケージ・サードパーティパッケージ（Fortify、Cashier、Livewire など）の対応状況の確認

以下は対象外とする。

| 作業 | 理由 |
|---|---|
| 同じメジャー内の更新（12.69 → 12.78 など） | Breaking Changes がないため、`composer update` と `composer audit` で足りる |
| PHP・MySQL・Docker イメージの更新 | 実行環境の更新は別の作業として扱う（#51 を参照） |
| 新機能の導入・設定ファイルの全面的な書き換え | 更新の差分を小さく保つため。必要なら別の Issue にする |

## 3. 公式情報の確認

### 3.1 情報源

| 確認すること | 情報源 |
|---|---|
| サポート期間（バグ修正・セキュリティ修正の期限） | [Laravel Release Notes - Support Policy](https://laravel.com/docs/13.x/releases#support-policy) |
| Breaking Changes の一覧 | [Laravel Upgrade Guide](https://laravel.com/docs/13.x/upgrade) |
| 新しいバージョンのスケルトンとの差分 | [laravel/laravel の比較（12.x...13.x）](https://github.com/laravel/laravel/compare/12.x...13.x) |
| フレームワークが要求する PHP のバージョン | `laravel/framework` の `composer.json`（`"php"` の行） |
| 各パッケージの対応状況 | 各パッケージのリリースノートと、Composer の dry-run の結果（4.4） |

※ URL の `13.x` と `12.x...13.x` は、更新先と更新元のバージョンに読み替える。

### 3.2 Dependabot のメジャー更新 PR の扱い

Dependabot が `laravel/framework` のメジャー更新 PR を作ることがある。この PR は `composer.json` の数字を上げるだけで、Upgrade Guide の対応やほかのパッケージの更新を含まない。そのため、**マージせず、依存関係の変化を見る参考にする**。

**作業を始めるとき（4.1）に、コメントを残して閉じる。** 開いたままにしておくと、作業中に誰かがマージしてしまい、作業ブランチの `composer.json` / `composer.lock` とコンフリクトする（#52 で実際に起きた）。閉じるときは「#52 で Upgrade Guide に沿って更新するため」のように、理由と Issue 番号をコメントに書く。

## 4. 事前準備

### 4.1 Issue と作業ブランチ

Issue に、更新元・更新先のバージョン、理由（サポート期間など）、完了条件を書く。ブランチ名には Issue 番号を入れる。

```bash
git switch main
git pull --ff-only origin main
git switch -c chore/52-upgrade-laravel-13
```

※ `52` は例。実際の Issue 番号を使う。

あわせて、Dependabot のメジャー更新 PR が開いていれば閉じる（3.2）。

### 4.2 更新前の状態を記録する

| コマンド | 何を確かめるか |
|---|---|
| `docker compose ps` | すべてのコンテナが起動しているか |
| `docker compose exec php php -v` | PHP のバージョン |
| `docker compose exec php php artisan --version` | Laravel のバージョン |
| `docker compose exec php composer show --direct` | `composer.json` に書いたパッケージ（直接の依存）とそのバージョン。更新後と比べて、何が変わったかを確かめる |
| `docker compose exec php composer audit` | 依存パッケージに既知の脆弱性がないか |
| `docker compose exec php php artisan test` | テストが全件通るか |

確認項目：

- [ ] すべてのコンテナが起動している
- [ ] PHP のバージョンが、更新先の Laravel が要求するバージョンを満たしている（3.1）
- [ ] `composer audit` の結果（更新前に脆弱性が残っていないか）
- [ ] テストが全件通る（**更新前に失敗しているテストがあると、更新が原因かどうか判断できない**）

記録の残し方：

- 結果は PR 本文の「更新前」の欄に貼る。全部を貼る必要はなく、バージョンの行・`composer audit` の結果・テストの件数があれば足りる
- PR を作るのは作業の最後でよい。それまでは、ターミナルの出力をメモに保存しておく
- PR を先に作りたい場合は、下書き（Draft）の PR にして、作業しながら本文を埋めていく

### 4.3 戻せる状態か確認する

- 作業前のコミットが `main` にあり、作業はブランチで行う
- `composer.json` / `composer.lock` を Git で戻せば、依存パッケージは元に戻せる（7 章）
- 開発用の DB は `migrate:fresh --seed` で作り直せる。シーダーにないデータを手元で作っている場合は、事前に `mysqldump` で退避する

### 4.4 依存関係の変化を調べる（dry-run）

実際には何も変えずに、更新したときに入れ替わるパッケージを確認する。

```bash
docker compose exec php composer require "laravel/framework:^13.0" "laravel/tinker:^3.0" --dry-run -W
```

確認項目：

- [ ] エラーにならない（`Your requirements could not be resolved` が出ない）
- [ ] エラーになる場合は、どのパッケージが新しい Laravel に未対応なのかを `composer why-not laravel/framework 13.0` で調べる
- [ ] メジャーバージョンが変わるパッケージ（例：`symfony/* 7 → 8`、`guzzlehttp/guzzle 7 → 8`）を書き出す。アプリのコードで直接使っているものがあれば、そのパッケージのアップグレードガイドも確認する

### 4.5 Upgrade Guide の影響調査

Upgrade Guide の項目を **Likelihood Of Impact（影響の可能性）が高い順に** 確認し、アプリに該当するかを調べる。調べた結果は「付録」の表の形で PR に残す。

調べ方の例：

```bash
grep -rnE "VerifyCsrfToken|ValidateCsrfToken|validateCsrfTokens" src/app src/bootstrap src/routes src/tests
grep -rnE "upsert\(" src/app src/database
grep -rnE "Cache::|cache\(\)|->remember" src/app
```

判断の基準：

| 結果 | 対応 |
|---|---|
| 該当する | 今回の PR で直す |
| 該当するが、直さなくても動く（非推奨の別名が残っている など） | 直すかどうかを決め、理由を PR に書く |
| 該当しない | 「該当なし」と、調べた方法（grep の内容など）を書く |

## 5. 更新作業

### 5.1 `composer.json` を更新する

Upgrade Guide の「Updating Dependencies」に書かれたパッケージと、PHP の要件を更新する。

```json
"php": "^8.3",
"laravel/framework": "^13.0",
"laravel/tinker": "^3.0",
```

※ すでに新しいバージョンになっているもの（Dependabot で上がった `tinker`、`phpunit` など）は変えない。

### 5.2 依存パッケージを更新する

```bash
docker compose exec php composer update laravel/framework laravel/tinker -W
```

- **`composer update` を引数なしで実行しない。** Laravel と関係のないパッケージまで上がると、問題が起きたときに原因を絞り込めない
- `-W`（`--with-all-dependencies`）は、Laravel が依存するパッケージ（Symfony など）も一緒に更新するために付ける

### 5.3 Breaking Changes に対応する

4.5 で「該当する」としたものを直す。1つの対応を1つのコミットにすると、レビューしやすく、戻すときも楽になる。

### 5.4 スケルトンとの差分を確認する

[laravel/laravel の比較](https://github.com/laravel/laravel/compare/12.x...13.x) で、`config/`、`bootstrap/`、`composer.json` などの変更を確認する。取り込みは必須ではない。取り込むものと見送るものを決め、理由を PR に書く。

### 5.5 作業中に main が進んだとき

作業中に main に別の PR（Dependabot の更新など）がマージされた場合は、main を取り込んでから PR を出す。

**`composer.lock` は、Git の自動マージやエディタでのコンフリクト解消で直さない。** lock は依存関係をまとめて計算した結果なので、行単位で混ぜると壊れる。コンフリクトとして表示されなくても、Git が黙って混ぜてしまうことがある（#52 では、同じパッケージが2回書かれた lock ができた）。

```bash
git fetch origin
git merge origin/main
# composer.json のコンフリクトを解消したあと、lock は main 側に戻してから、5.2 の更新をやり直す
git checkout origin/main -- src/composer.lock
docker compose exec php composer update laravel/framework laravel/tinker -W
docker compose exec php composer install
```

- `composer.json` のコンフリクトは、作業ブランチ側（更新先のバージョン）を残すのが基本。main 側で別のパッケージが追加・更新されていれば、その行も残す
- lock を main 側に戻すのは、main で更新されたほかのパッケージ（Dependabot の更新など）を失わないため。そのうえで 5.2 と同じ `composer update` を実行し、Laravel の更新を lock に入れ直す
- **最後に `composer install` を実行し、エラーが出ないことを確かめる。** `composer validate` だけでは、lock の中の重複などを見つけられない（6.1）
- 取り込んだ後は、6 章の検証をもう一度行う

## 6. 更新後の検証

### 6.1 バージョンと要件

| コマンド | 何を確かめるか |
|---|---|
| `docker compose exec php php artisan --version` | Laravel が更新先のバージョンになっているか |
| `docker compose exec php composer show --direct` | 4.2 の結果と比べて、変わったパッケージ・変わらなかったパッケージ |
| `docker compose exec php composer check-platform-reqs` | PHP のバージョンや拡張が、パッケージの要件を満たしているか |
| `docker compose exec php composer validate --strict` | `composer.json` と `composer.lock` が一致しているか。**lock の中身が壊れていないか（同じパッケージの重複など）までは確かめられない**ので、`composer install` がエラーなく終わることもあわせて確認する |
| `docker compose exec php composer audit` | 依存パッケージに既知の脆弱性がないか |

- [ ] Laravel が更新先のバージョンになっている
- [ ] PHP 拡張などの要件を満たしている
- [ ] `composer.json` と `composer.lock` が一致している
- [ ] 新しく脆弱性が見つかっていない

### 6.2 自動テストとコードスタイル

```bash
docker compose exec php php artisan config:clear
docker compose exec php php artisan test
docker compose exec php vendor/bin/pint --test
```

- [ ] テストが全件通る（件数が更新前と同じ）
- [ ] 実行中に `Deprecated` の警告が出ていない。出ている場合は、その内容を記録する

### 6.3 画面での確認

自動テストでは確かめていない部分を、ブラウザで確認する。

| 機能 | 確認すること |
|---|---|
| 会員登録・メール認証 | 認証メールが Mailpit に届き、リンクで認証できる |
| ログイン・ログアウト | ログインでき、ログアウトでき、ログイン失敗時にエラーが表示される |
| 商品一覧・検索・詳細 | 一覧・マイリスト・検索・詳細が表示される |
| いいね・コメント | 登録・解除ができる |
| 出品 | 画像付きで出品できる |
| 購入（Livewire） | 支払い方法を切り替えると、確認欄の表示が変わる |
| 購入（Stripe） | 「購入する」を押すと、Stripe のテスト決済画面に移動する |
| プロフィール | 表示・編集・住所変更ができる |

### 6.4 ログ

```bash
docker compose logs php --tail=50
tail -n 50 src/storage/logs/laravel.log
```

- [ ] 画面の確認中に、エラーや `Deprecated` が出ていない

### 6.5 CI

- [ ] PR の CI（Tests & Pint、Dependency audit）が通る

## 7. 問題が起きたときの戻し方

依存パッケージは、`composer.json` と `composer.lock` を戻してインストールし直せば元に戻る。

```bash
git checkout main -- src/composer.json src/composer.lock
docker compose exec php composer install
docker compose exec php php artisan config:clear
docker compose exec php php artisan test
```

マージした後に問題が分かった場合は、マージコミットを `git revert -m 1 <マージコミット>` で打ち消す PR を作る。

今回の更新では DB のマイグレーションを変えないため、DB を戻す必要はない。マイグレーションを追加・変更した場合は、4.3 で退避したデータから戻す。

## 8. 記録

PR には次の項目を書く。

- 更新元・更新先のバージョン（Laravel、主なパッケージ）
- 4.2 と 6.1 の結果（更新前・更新後）
- 4.4 でメジャーバージョンが変わったパッケージ
- 4.5 の影響調査の表（付録の形式）
- 5.4 で取り込んだもの・見送ったものと理由
- 6.2〜6.5 の検証結果

## 9. 完了条件（Definition of Done）

- [ ] Upgrade Guide のすべての項目について、該当するかどうかと、その根拠を記録した
- [ ] Laravel が更新先のバージョンになり、`composer audit` で脆弱性が0件
- [ ] テストが全件通り、CI も通る
- [ ] 6.3 の画面確認がすべて問題ない
- [ ] PR に、8 章の記録をすべて書いた
- [ ] 作業中に手順書の分かりにくい箇所が見つかった場合は、手順書を直した
- [ ] Dependabot のメジャー更新 PR を、作業を始めるときに閉じた（3.2）

## 10. 関連ドキュメント

- [README（環境構築）](README.md)
- [Laravel Upgrade Guide](https://laravel.com/docs/13.x/upgrade)
- [Laravel Release Notes](https://laravel.com/docs/13.x/releases)
- [Composer - CLI commands](https://getcomposer.org/doc/03-cli.md)

---

## 付録：Laravel 12 → 13 の影響調査（2026-12-31）

Upgrade Guide の全項目を対象に、このアプリへの影響を調べた結果。

### A. 依存関係（4.4 の dry-run の結果）

- Laravel 13 は PHP `^8.3` を要求する。実行環境は PHP 8.4 なので満たしている。`composer.json` の `"php": "^8.2"` は `^8.3` に上げる
- Fortify・Cashier・Livewire・Passkeys・Collision などは、今のバージョンのまま Laravel 13 に対応していて、更新は不要
- `laravel/tinker`（3.2）と `phpunit/phpunit`（13.5）は、Dependabot で更新済み。Upgrade Guide の要件（tinker `^3.0`、PHPUnit `^12.0` 以上）を満たしている
- メジャーバージョンが変わるパッケージ：`symfony/*`（7 → 8）、`guzzlehttp/guzzle`（7 → 8）、`brick/math`（0.14 → 1.0）。アプリのコードではどれも直接使っていない

### B. Upgrade Guide の各項目

| 影響 | 項目 | このアプリ | 対応 |
|---|---|---|---|
| High | 依存パッケージの更新 | 該当 | 5.1・5.2 で更新する |
| High | CSRF ミドルウェアの名前変更（`VerifyCsrfToken` → `PreventRequestForgery`） | 該当。`bootstrap/app.php` で `validateCsrfTokens(except: ['stripe/*'])` を使っている | `validateCsrfTokens` は Laravel 13 でも別名として残っていて、そのまま動く。新しい名前の `preventRequestForgery` に書き換えるかを決める |
| Medium | Cache の `serializable_classes` | 該当しない。アプリでキャッシュを使っていない | なし |
| Medium | MySQL の `upsert` の `uniqueBy` の検証 | 該当しない。`upsert` を使っていない | なし |
| Low | Cache の接頭辞・セッション Cookie 名 | 該当しない。`config/cache.php` はすでにハイフン区切り、`config/session.php` で Cookie 名を定義している | なし |
| Low | セッションの `serialization` 設定 | `config/session.php` にこの設定がなく、これまでどおり `php` で動く | `json` にするとより安全だが、ログイン中のセッションは切れる。開発環境なので影響は小さい。取り込むかを決める |
| Low | MySQL の `DELETE ... JOIN` | 該当しない | なし |
| Low | `Container::call` と nullable なクラスの既定値 | 該当しない | なし |
| Low | ポリモーフィックな中間テーブル名 | 該当しない。`morphToMany` を使っていない | なし |
| Low | Collection のシリアライズでリレーションも復元 | 該当しない | なし |
| Low | Queue のイベント（`JobAttempted`、`QueueBusy`） | 該当しない。キューを使っていない | なし |
| Low | ドメインルートの優先順位 | 該当しない。`Route::domain` を使っていない | なし |
| Low | Manager の `extend` | 該当しない | なし |
| Low | `Str` のファクトリーがテストごとにリセット | 該当しない。テストで `Str::createUuidsUsing` などを使っていない | なし |
| Low | Symfony の PHP 8.5 polyfill とグローバル関数の衝突 | 該当しない | なし |
| Low | ページネーションの Bootstrap ビュー名 | 該当しない。ページネーションを使っていない | なし |
| Low | グローバルスコープの削除（ネストした where） | 該当しない | なし |
| Very Low | Contracts（`MustVerifyEmail` などへのメソッド追加） | `User` は `MustVerifyEmail` を実装しているが、継承元の `Illuminate\Foundation\Auth\User` が同名のトレイトでメソッドを用意しているので影響なし | なし |
| Very Low | HTTP クライアントの `throw` / `throwIf` | 該当しない。HTTP クライアントを使っていない | なし |
| Very Low | パスワードリセットの件名、通知と削除済みモデル | 該当しない | なし |
| Very Low | `Js::from` が Unicode をエスケープしない | 該当しない | なし |
| Very Low | `withScheduling` の登録タイミング、Model の起動処理 | 該当しない | なし |

### C. 作業中に起きたこと（#52 / PR #67）

| 起きたこと | 原因 | 対応 | 手順書への反映 |
|---|---|---|---|
| `composer.json` がコンフリクトした | 作業中に Dependabot の PR #65（`laravel/framework` 13.49.0）が main にマージされた | 作業ブランチ側（`^13.0`、lock は 13.50.0 で検証済み）を残した | 3.2・4.1：作業を始めるときに PR を閉じる |
| CI の `composer install` が失敗した | main を取り込んだとき、Git が `composer.lock` を自動でマージし、`symfony/polyfill-deepclone` が2回書かれた。`composer validate` は `valid` になった | マージ前の作業ブランチの lock に戻した | 5.5・6.1：lock はマージせず作り直し、`composer install` で確かめる |
| CI の `composer audit` が失敗した | 作業中に `spomky-labs/cbor-php`（Passkeys が使う WebAuthn の部品）の脆弱性（GHSA-g5f9-xc77-6mhq、medium）が公開された。この PR が原因ではない | `composer update spomky-labs/cbor-php` で 3.5.1 → 3.5.2 にした。別の PR にすると再び lock がコンフリクトするため、この PR に別のコミットとして入れた | なし（CI の監査が想定どおりに働いた例） |
