# 神社めし呑み 社務所（jinja-meshinomi-admin）

[![CI](https://github.com/takaharu-dev/jinja-meshinomi-admin/actions/workflows/ci.yml/badge.svg)](https://github.com/takaharu-dev/jinja-meshinomi-admin/actions/workflows/ci.yml)

神社と、参拝後に寄りたいごはん・地酒のお店を紹介するサイト「神社めし呑み」の管理画面です。神社・お店・特集・参拝記録などを登録し、MySQL 互換の DB（本番は TiDB Cloud）に保存します。

- 本体サイト：[takaharu-dev/jinja-meshinomi](https://github.com/takaharu-dev/jinja-meshinomi)（React + TypeScript / Go）
- この管理画面：Laravel 13 + Filament 5 / TiDB Cloud Starter（本番）・MySQL 8.4（開発）

本体は今、データを Go のコード（`backend/data.go` など）に直接書いています。この管理画面で DB にデータを登録し、あとで本体の Go API が同じ DB を直接読む形に切り替える予定です。

> [!NOTE]
> 開発中です。進み具合は [issues](https://github.com/takaharu-dev/jinja-meshinomi-admin/issues) を見てください。下の構成やテーブルには、まだ作っていないもの（予定）も含みます。

## 構成

```mermaid
flowchart LR
    visitor([サイトの訪問者])
    admin([運営者])

    subgraph main["本体 jinja-meshinomi"]
        react["React<br/>（Vite）"]
        go["Go API<br/>（標準ライブラリ）"]
    end

    subgraph this["このリポジトリ"]
        laravel["Laravel + Filament<br/>管理画面"]
    end

    db[("DB<br/>本番：TiDB Cloud<br/>開発：MySQL（Sail）")]
    storage[("写真<br/>Cloudflare R2")]

    visitor --> react
    react -- "/api/*" --> go
    go -. "読み取りのみ（予定）" .-> db
    admin -- "許可 IP ＋ ログイン" --> laravel
    laravel -- "読み書き" --> db
    laravel --> storage
    visitor -- "img.jinja-meshinomi.com" --> storage
```

- 書き込むのは管理画面だけ。Go API は読むだけにして、書き込みの経路を1つにする
- テーブルの定義（マイグレーション）はこのリポジトリが持つ

## 画面

左のメニューは「何をしたいか」で3つに分けている。

| グループ | 項目 | できること |
|---|---|---|
| 一覧を見る | 神社 | 基本情報・紹介文・地酒・公開の編集。編集画面の下のタブで悩み（メイン）・祭神（並び順。先頭が主祭神）・くくり・最寄り駅（徒歩分数・最寄り）・参拝後のお店（距離・おすすめ）・写真を紐づける。祭神とくくりはタブからその場で新しく作れる。一覧の上のタブで「公開中」「非公開」「写真がない」に絞れる |
| | 参拝記録 | 参拝した日・神社・寄ったお店・本文（段落は空行区切り）。写真 |
| | お店 | 店名・ジャンル・予算・日本酒・一人でも入りやすいか。写真 |
| | 特集 | タイトル（件数を入れられる）・導入文・説明文・メイン写真。書き方は「自由に書く」（ブログのように書き、途中に写真・神社カード・地酒カード・きつさの表を差し込む）、「神社ごとに書く」（神社を選んで並べ、神社ごとに見出し・本文・きつさを書く。締めの文章も）、「条件で自動」（悩み・エリア・こだわり・キーワード）の3つ。「神社ごとに書く」から「自由に書く」に変えると、書いた内容を本文に移す。どちらも、非公開のまま「記事を確認」で流れを読める |
| | 地酒 | 都道府県ごとの、その土地で有名なお酒。酒蔵・市区町村・紹介・ゆかりの神社とのつながり。写真 |
| 設定（ふだんは触らない） | 悩み・都道府県・市区町村・駅・祭神・くくり | 表示名・スラッグ・コード・並び順など。最初に整えたら、ふだんは触らない。くくりは「東京十社」「神宮」「大社」「東照宮」「天満宮」のような神社をまとめる呼び名 |

- ホーム（ダッシュボード）には「登録の状況」として、神社（公開中・非公開）・神社を登録した都道府県・悩み・祭神・お店（日本酒が飲めるお店）・日本酒の銘柄（御神酒のある神社）の数を出す。押すとその一覧を開く。登録は各一覧の右上のボタンから行う
- メニューには件数を出し、一覧の見出しは「神社の一覧」、右上のボタンは「神社を登録」のように、何の画面で何ができるかを言葉で示す
- データがまだない一覧には「まだ登録されていません／右上のボタンから追加できます。」と出す
- 写真の画面は神社・お店・参拝記録・祭神・地酒で共通。保存先は `ADMIN_PHOTO_DISK` で切り替える
- アップロードした写真は、長い辺を1600ピクセルまで縮めて WebP にしてから保存する（元のファイルは保存しない）。スマホ写真の向き（EXIF）も反映する
- ほかのデータで使われているもの（参拝記録がある神社、神社に紐づいているお店など）は消せず、通知で理由を出す

## 設計判断

### 管理画面を別リポジトリにした

- 本体（React / Go）と言語もデプロイ先も違うので、リポジトリを分けた方がそれぞれの CI・依存関係・リリースが単純になる
- 管理画面は運営者しか使わないので、公開サイトと一緒にデプロイする必要がない。管理画面を止めても公開サイトは動き続ける
- 管理画面は CRUD 画面・ログイン・ファイルアップロードが中心で、Laravel + Filament ならほとんど標準機能で作れる。Go で一から作るより早く、保守もしやすい

### IP 制限とログインの二重化

- ログイン（Filament 標準）に加えて、許可した IP 以外からは全リクエストを 403 にしている（`app/Http/Middleware/RestrictIpAddress.php`）
- ログイン画面そのものを外から見えなくすることで、パスワードの総当たりや、Laravel・Filament の脆弱性を突かれる危険を減らす
- 設定し忘れたときに開いてしまわないよう、`ADMIN_IP_RESTRICTION_ENABLED` が未設定なら有効、`ADMIN_ALLOWED_IPS` が空なら全部拒否にしている
- ユーザー登録画面・パスワード再設定画面は作らない。管理者は `artisan admin:create` で作る

### 本番の運用：管理画面はサーバーに置かない

- 管理画面を使うのは運営者だけなので、サーバーにはデプロイせず、運営者の PC の Sail で動かす。サーバー代・デプロイ・保守が要らず、管理画面そのものが外から見えない
- 本番のデータは **TiDB Cloud Starter**（MySQL 互換、無料枠あり、東京リージョン）に置く。PC の管理画面から TLS で直接つないで読み書きする
- 開発・お試しは **Sail の MySQL コンテナ**（`.env.example` の既定値）。本番のデータを壊さずに試せる。TiDB を開発用にもう1つ持つことも考えたが、個人サイトの規模なら1つで足りると判断した
- 写真は Cloudflare R2 に置くので（下の「その他」）、管理画面がどこで動いていても公開サイトから見える
- その代わり、編集できるのは管理画面を動かしている PC からだけ。外出先から使いたくなったらサーバーに置くことを考える

### DB を共有する構成

- 管理画面が書き、本体の Go API が同じ DB を読む。管理画面に API を作って Go から呼ぶ形に比べて、通信と実装が1段少ない
- その代わり、テーブルの形が本体との約束（インターフェース）になる。Go から読みやすいように、次のルールで設計している
  - テーブル名・カラム名は snake_case
  - 主キーは bigint の `id`。URL に使う ID は別に `slug`（unique）で持つ（本体の `/shrines/atago` のような URL をそのまま使える）
  - 全テーブルに `created_at` / `updated_at`
  - 公開・非公開を切り替えるもの（神社・特集・参拝記録）には `is_published`
  - ポリモーフィック関連（写真）は `Relation::enforceMorphMap` で `shrine` / `visit_log` / `shop` のような短い名前にする。クラス名（`App\Models\Shrine`）が DB に入ると Go 側で扱いにくいため
  - 外部キーの削除時の動き（`restrict` / `cascade` / `set null`）は、既定に頼らずマイグレーションに明示する

### 本体の仕様から意図的に変えたところ

| 本体 | この管理画面 | 理由 |
|---|---|---|
| 神社の悩みは1つ | 複数持てる（`shrine_worry`、メインは `is_primary`） | 例えば金運と厄除けの両方で知られる神社がある |
| 神社ごとにお店を直書き | お店を独立したテーブル（`shops`）にして、神社・参拝記録から使い回す | 同じお店を複数の神社や参拝記録で紹介できるように |
| 「日本酒が飲めるお店あり」「一人でも入りやすいお店」は神社のタグ | お店の属性（`has_sake` / `solo_friendly`） | お店の性質なので。神社のフラグは御朱印（`has_goshuin`）だけ |
| 「駅から徒歩5分以内」はタグ | カラムを持たず、`shrine_station` の最寄り駅の `walk_minutes` から判定 | 同じ情報を二重に持たない |
| `worryDays`（こんな日に行きたい） | `worry_scenes` | 日付ではなく「行きたくなる場面」の文章なので、名前から分かるように |

### シークレットはすべて環境変数から読む

- DB の接続情報・`APP_KEY`・許可 IP・管理者のパスワードなどは、すべて環境変数から読む。本番では AWS SSM Parameter Store などから渡す想定（ホスティングは未定）
- `.env` はコミットしない。`.env.example` にはダミー値だけを書く（例の IP は RFC 5737 のドキュメント用アドレス）
- `admin:create` のパスワードは、シェルの履歴に残らないよう引数では受け取らない

### コードの厳密さ

- 全 PHP ファイルに `declare(strict_types=1)`。Laravel Pint の `declare_strict_types` ルールで強制し、書き忘れは CI で落ちる
- 本番以外では `Model::shouldBeStrict()` を有効にし、N+1 になる遅延読み込みや `$fillable` 外への代入を例外にする

### その他

- **Docker は Laravel Sail**：Laravel 公式の方法で、`compose.yaml` や Dockerfile を自前で管理しなくて済み、見る人も構成を把握しやすい。初回のイメージビルドが重い（10〜20 分）のが欠点
- **フロントのビルド環境（Vite / Tailwind）は入れていない**：画面は Filament 標準のレイアウトで足り、色・フォント・ロゴはパネルの設定で本体に揃えている
- **写真の保存先は Cloudflare R2**：S3 互換なので Laravel 標準の `s3` ドライバで扱え、無料枠（保存 10GB/月）が大きく、配信の転送量が無料。カスタムドメイン `img.jinja-meshinomi.com` で公開する
  - DB（`photos.path`）にはバケット内のパス（`photos/xxxx.jpg`）だけを保存し、URL は表示するときに組み立てる。配信元のドメインを変えても DB を書き換えなくて済む
  - 管理画面からの書き込みは、このバケットの読み書きだけに絞った API トークンで行う
  - ディスク名は設定値（`ADMIN_PHOTO_DISK`）で持ち、ローカルで試すときは `public` にもできる
- **写真は縮めて WebP にし、1年キャッシュさせる**（`app/Support/PhotoOptimizer.php`）：スマホの写真は数MB〜十数MBあり、そのまま出すとサイトが重い。サイトで出すのは大きくても幅1000ピクセル前後なので、長い辺を1600ピクセル（高解像度の画面でもきれいな大きさ）まで縮め、WebP（画質80）にする。数MBの写真が数百KBになる
  - 保存するときに `Cache-Control: public, max-age=31536000, immutable` を付ける。ファイル名は毎回ランダムで、同じ名前のまま中身が変わらないため。ブラウザと Cloudflare の CDN がこれを見てキャッシュする
  - 変換は外部サービス（Cloudflare Images など）を使わず、PHP の GD で行う。無料枠や課金を気にしなくて済む
  - 縮める前に上げた写真は `photos:optimize` で変換し直せる（下の「写真を変換し直す」）

## テーブル

```mermaid
erDiagram
    worries ||--o{ worry_scenes : ""
    areas ||--o{ stations : ""
    areas ||--o{ shrines : ""
    shrines ||--o{ shrine_worry : ""
    worries ||--o{ shrine_worry : ""
    shrines ||--o{ shrine_station : ""
    stations ||--o{ shrine_station : ""
    shrines ||--o{ shrine_shop : ""
    shops ||--o{ shrine_shop : ""
    shrines ||--o| shrine_sakes : ""
    shrines ||--o{ shrine_deity : ""
    deities ||--o{ shrine_deity : ""
    shrines ||--o{ shrine_shrine_group : ""
    shrine_groups ||--o{ shrine_shrine_group : ""
    features ||--o{ feature_shrine : ""
    shrines ||--o{ feature_shrine : ""
    prefectures ||--o{ sakes : ""
    shrines |o--o{ sakes : ""
    shrines ||--o{ visit_logs : ""
    shops |o--o{ visit_logs : ""

    worries {
        string slug UK
        string label
        string icon
        int sort_order
    }
    worry_scenes {
        bigint worry_id FK
        string text
        int sort_order
    }
    areas {
        char code UK
        string slug UK
        string label
    }
    stations {
        string name
        bigint area_id FK
    }
    shrines {
        string slug UK
        string name
        bigint area_id FK
        decimal latitude
        decimal longitude
        bool has_goshuin
        bool is_published
    }
    shrine_worry {
        bigint shrine_id FK
        bigint worry_id FK
        bool is_primary
    }
    shrine_station {
        bigint shrine_id FK
        bigint station_id FK
        int walk_minutes
        bool is_nearest
    }
    shops {
        string name
        string genre
        bool has_sake
        bool solo_friendly
    }
    shrine_shop {
        bigint shrine_id FK
        bigint shop_id FK
        string distance
        string recommend
    }
    shrine_sakes {
        bigint shrine_id FK
        bool has_omiki
        string recommended_brand
    }
    sakes {
        bigint prefecture_id FK
        string name
        string brewery
        string municipality
        bigint shrine_id FK
        string shrine_note
    }
    deities {
        string name UK
        string slug UK
        string kana
        string summary
        text description
        text myth
    }
    deities ||--o{ deity_worry : ""
    worries ||--o{ deity_worry : ""
    shrine_deity {
        bigint shrine_id FK
        bigint deity_id FK
        int sort_order
    }
    shrine_groups {
        string slug UK
        string name UK
        text description
        int sort_order
    }
    shrine_shrine_group {
        bigint shrine_id FK
        bigint shrine_group_id FK
    }
    features {
        string slug UK
        string title
        bool is_curated
        json conditions
        text closing
        bool is_published
    }
    feature_shrine {
        bigint feature_id FK
        bigint shrine_id FK
        string heading
        text body
        int difficulty
        int sort_order
    }
    visit_logs {
        string slug UK
        date visited_on
        bigint shrine_id FK
        bigint shop_id FK
        bool is_published
    }
    photos {
        string photoable_type
        bigint photoable_id
        string path
        int sort_order
    }
```

- 主なカラムだけ載せています。全テーブルに `id` と timestamps があります
- `photos` は神社・参拝記録・お店・祭神・地酒・特集に付くポリモーフィック関連です（`photoable_type` は `shrine` / `visit_log` / `shop` / `deity` / `sake` / `feature`）。フリー素材や生成AIの画像は `credit`・`license`・`source_url` に出典を入れ、本体で表示します
- 祭神（`deities`）は `shrine_deity.sort_order` の先頭を主祭神として本体に出す。同じ神様は複数の神社で使い回す
- 祭神には本体の祭神ページに出す紹介（`summary`・`aliases`・`description`・`myth`）、ご利益（`deity_worry`）、写真を持てる。どれも空ならページに出さない
- 祭神の `slug` は本体の祭神ページ（`/deities/{slug}`）の URL。空のまま保存すると読みがなからローマ字で作る（`app/Support/KanaRomaji.php`）。slug が空の祭神は `artisan deities:fill-slugs` でまとめて埋められる
- 都道府県・市区町村（`prefectures`・`areas`。画面では「市区町村」、本体では「エリア」）は、全国地方公共団体コード（`code`。都道府県は2桁、市区町村は5桁）の順に並べる。都道府県のコードは表示名から自動で入る。市区町村のコードは `make area-codes`（`artisan areas:fill-codes`）で、国土地理院の住所検索・逆ジオコーディング API から入れられる。分からなかったものは画面で手入力する
- 神社の創建（`founded_year`・`founded_label`・`founded_note`）は本体の神社年表（`/timeline/shrines`）に出す。`founded_label` が空の神社は出さない。調べた値は `database/data/shrine_founded.csv` に出典つきでまとめてあり、`artisan shrines:fill-founded`（本番は `make founded-prod`）で、創建が空の神社にだけ入れる
- 神社の `latitude`・`longitude` は本体の詳細ページに地図を埋め込むのに使う（空なら地図の代わりに「Googleマップで開く」の枠）。編集画面の「住所から取得」か、`artisan shrines:geocode` で空の神社をまとめて、住所から入れられる（国土地理院の住所検索 API。キー不要）。`--dry-run` で確認だけ、`--all` で入っている神社も調べ直す
- 地酒（`sakes`）は産地（都道府県）ごとのお酒で、神社ごとの御神酒・おすすめ銘柄（`shrine_sakes`）とは別のもの。調べた値は `database/data/sakes.csv` にまとめてあり、`artisan sakes:fill`（本番は `make sakes-prod`）で、まだ登録していないものだけ入れる。`--photos` を付けると、Wikimedia Commons の写真も撮影者・ライセンスつきで入れる。公開サイトにはまだ出していない
- くくり（`shrine_groups`）は、あとで本体にくくり別の一覧ページを作れるよう `slug` を持つ。よく使うものは `artisan db:seed --class=ShrineGroupSeeder` で入る
- `features.conditions` は、本体の `/api/shrines` と同じ形式（`worry` / `area` / `k` / `q`）の検索条件です。`features.is_curated` が false の特集に並べる神社は、この条件で自動で決まります。条件が空のときは `{}` を入れます
- `features.is_article` が true の特集は、`content` に入れた記事を出します（エディタ TipTap の JSON）。差し込める部品は `app/Support/FeatureArticle.php` の `BLOCKS` で、本体の `backend/article.go` と揃えます。記事の写真は `photos` ではなく `content` の中にパスを持ちます
- `features.is_curated` が true の特集は、`feature_shrine` に入れた神社を `sort_order` の順に並べます（`heading` 見出し・`body` 本文・`difficulty` きつさ1〜3）。特集で使っている神社は削除できません

## ローカルでの起動

Docker と PHP 8.3 以上・Composer が必要です。

```sh
composer install
cp .env.example .env
./vendor/bin/sail up -d                 # 初回はイメージのビルドに 10〜20 分
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link  # アップロードした写真を公開する
./vendor/bin/sail artisan admin:create  # 管理者ユーザーを作る
```

http://localhost:8000/admin を開き、作った管理者でログインします。ポートは本体の Go API（8080）と重ならない 8000 にしています。

```sh
./vendor/bin/sail stop   # 止める
./vendor/bin/sail up -d  # また起動する（2回目からは数秒）
```

### make で打つ

よく使うコマンドは `make` で短く打てます。`make` だけで一覧が出ます。

```sh
make up              # Sail を起動する
make migrate         # 開発の DB にマイグレーションする
make migrate-status  # つないでいる DB と、マイグレーションの実行状況を見る
make test            # テスト
make lint            # Pint で書き方を確かめる（make fix で直す）
make down            # 止める
```

- 開発向けのコマンド（`migrate`・`rollback`・`seed`・`geocode` など）は、`.env` が本番の DB（TiDB Cloud）を向いていると止まる
- 本番向けは `*-prod`（`make migrate-prod`・`make geocode-prod` など）。`.env` が本番を向いていないと止まり、向いていればホスト名を出して `y` で確認してから実行する

### 本番（TiDB Cloud）につなぐ

ふだんの開発は上の手順（Sail の MySQL）で行います。本番のデータを登録するときは、`.env` の DB の設定を TiDB Cloud に向けます。

1. TiDB Cloud のコンソールで `jinja-meshinomi` を開き、右上の **Connect** からホスト・ユーザー名・パスワードを確認する（パスワードは生成した画面でしか見られない）
2. `.env` の DB の設定を書き換える（`.env` はコミットしない）

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=gateway01.ap-northeast-1.prod.aws.tidbcloud.com
   DB_PORT=4000
   DB_DATABASE=jinja_meshinomi
   DB_USERNAME=xxxxxxxx.root
   DB_PASSWORD=（Connect で生成したもの）
   # TiDB Cloud は TLS 必須。Sail のコンテナ（Ubuntu）の中の CA 証明書を指す
   MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt
   ```

3. 設定を読み込み直して、つながるか確かめる

   ```sh
   ./vendor/bin/sail artisan config:clear
   ./vendor/bin/sail artisan migrate:status
   ```

   （`make migrate-status-prod` でも同じことができる。2回目からのマイグレーションは `make migrate-prod`）

4. 初めてつなぐとき（DB が空のとき）は、テーブル・マスタ・管理者を作る

   ```sh
   ./vendor/bin/sail artisan migrate --force
   ./vendor/bin/sail artisan db:seed --force
   ./vendor/bin/sail artisan admin:create
   ```

- `APP_ENV=production` にすると `migrate` などで確認を求められるので、`--force` を付ける
- 本番につないでいる間に `migrate:fresh` や `db:wipe` を実行すると、本番のデータが消える。開発に戻すときは `.env` の DB の設定を元に戻し、`config:clear` する
- TiDB Cloud Starter は MySQL 8 の関数インデックスに対応していない。マイグレーションで部分 unique を作るときは、仮想生成カラムの unique で代わりにする（#29）

### 写真を変換し直す

WebP になっていない写真（縮める仕組みを入れる前に上げたもの）を、縮めて WebP にし直し、DB のパスを新しいファイルに書き換えます。

```sh
./vendor/bin/sail artisan photos:optimize --dry-run           # 変換する写真を確かめるだけ
./vendor/bin/sail artisan photos:optimize                     # 変換する（元のファイルは残す）
./vendor/bin/sail artisan photos:optimize --delete-originals  # 変換して、元のファイルも消す
```

- 本番の写真を変換するときは、上の「本番（TiDB Cloud）につなぐ」の設定で R2（`ADMIN_PHOTO_DISK=s3`）につないだ状態で実行する
- API には1〜2分で新しい写真が出るが、公開サイトの書き出し済みのページは、作り直すまで元のファイルを指している。そのため元のファイルは標準では残す。本体リポジトリの GitHub Actions「frontend を定期的に作り直す」（rebuild-frontend-daily.yml）を手動で動かすか、毎朝の作り直しを待つ
- 残した元のファイルは、作り直したあとに Cloudflare の R2 の画面から消してよい（残っていても害はない）

### 環境変数

`.env.example` にない値は Laravel の標準です。管理画面に固有のものは次のとおりです。

| 環境変数 | 内容 |
|---|---|
| `ADMIN_IP_RESTRICTION_ENABLED` | IP 制限の有効・無効。ローカルは `false`。未設定なら有効 |
| `ADMIN_ALLOWED_IPS` | 許可する IP をカンマ区切りで指定。CIDR（`198.51.100.0/24`）と IPv6 も可。空なら全部拒否 |
| `ADMIN_PHOTO_DISK` | 写真のアップロード先のディスク。R2 に置くなら `s3`、ローカルで試すだけなら `public` |
| `ADMIN_SITE_URL` | 編集画面の「公開したときの URL」のリンク先にする本体のサイト。未設定なら `https://jinja-meshinomi.com` |
| `AWS_*` | R2 の接続情報。`AWS_ENDPOINT` は R2 の S3 API の URL、`AWS_URL` は公開用ドメイン（`https://img.jinja-meshinomi.com`） |
| `ADMIN_PASSWORD` | `admin:create` で使うパスワード（12文字以上）。空なら実行時に入力を求める |
| `APP_PORT` / `FORWARD_DB_PORT` | Sail がホスト側に公開するポート |

### テストと Lint

```sh
./vendor/bin/sail test           # テスト（Pest。MySQL の testing データベースを使う）
./vendor/bin/sail composer lint  # Lint（Laravel Pint）
```

GitHub Actions でも、PR ごとにテストと Lint を実行しています。

## 開発の流れ

1. 作業ごとに GitHub の issue を立てる
2. main から `feature/{issue番号}` のブランチを切る（例：issue #5 → `feature/5`）
3. `feature/{issue番号}` → main の PR を作る。本文の1行目に `Closes #{issue番号}`、続けて変更内容と確認方法を書く
4. テストと Lint が通ってからマージする。main へ直接 push はしない
