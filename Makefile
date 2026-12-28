# よく使うコマンドを短く打つための Makefile。`make` だけで一覧が出る
# 開発（Sail の MySQL）向けのコマンドと、本番（TiDB Cloud）向けの *-prod に分けている。
# 本番につなぐ手順は README の「本番（TiDB Cloud）につなぐ」を参照

SAIL ?= ./vendor/bin/sail
ARTISAN = $(SAIL) artisan

# いま .env でつないでいる DB のホスト。本番（TiDB Cloud）かどうかの判定に使う
DB_HOST_NOW = $(shell grep -E '^DB_HOST=' .env 2>/dev/null | tail -n 1 | cut -d= -f2- | tr -d "\"' ")
PROD_HOST_PATTERN = tidbcloud.com

.DEFAULT_GOAL := help
.PHONY: help up down restart shell tinker migrate migrate-status rollback seed admin storage-link \
	test lint fix geocode geocode-dry area-codes area-codes-dry migrate-prod migrate-status-prod geocode-prod geocode-dry-prod area-codes-prod area-codes-dry-prod links-dry-prod links-prod sakes-dry-prod sakes-prod \
	db-host guard-dev guard-prod

help: ## コマンドの一覧を出す
	@grep -hE '^[a-zA-Z_-]+:.*## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*## "}; {printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'

# ---------- Sail ----------

up: ## Sail を起動する（http://localhost:8000/admin）
	@$(SAIL) up -d

down: ## Sail を止める
	@$(SAIL) stop

restart: down up ## Sail を起動し直す

shell: ## アプリのコンテナに入る
	@$(SAIL) shell

tinker: ## tinker を開く
	@$(ARTISAN) tinker

# ---------- 開発の DB（Sail の MySQL） ----------

migrate: guard-dev ## 開発の DB にマイグレーションする（本番につないでいたら止める）
	@$(ARTISAN) migrate

migrate-status: ## マイグレーションの実行状況を見る（つないでいる DB を先に出す）
	@$(MAKE) --no-print-directory db-host
	@$(ARTISAN) migrate:status

rollback: guard-dev ## 開発の DB で、直前のマイグレーションを戻す
	@$(ARTISAN) migrate:rollback

seed: guard-dev ## 開発の DB にマスタを入れる
	@$(ARTISAN) db:seed

admin: ## 管理者ユーザーを作る（つないでいる DB に作る）
	@$(MAKE) --no-print-directory db-host
	@$(ARTISAN) admin:create

storage-link: ## アップロードした写真を公開する（初回だけ）
	@$(ARTISAN) storage:link

geocode-dry: guard-dev ## 緯度・経度が空の神社に入る値を確かめるだけ（開発の DB）
	@$(ARTISAN) shrines:geocode --dry-run

area-codes-dry: guard-dev ## 市区町村コードが空の市区町村に入る値を確かめるだけ（開発の DB）
	@$(ARTISAN) areas:fill-codes --dry-run

area-codes: guard-dev ## 市区町村コードが空の市区町村に、国土地理院の API で調べたコードを入れる（開発の DB）
	@$(ARTISAN) areas:fill-codes

geocode: guard-dev ## 緯度・経度が空の神社に、住所から緯度・経度を入れる（開発の DB）
	@$(ARTISAN) shrines:geocode

# ---------- テスト・コード整形 ----------

test: ## テストを動かす
	@$(ARTISAN) test

lint: ## コードの書き方を確かめる（Pint。直さない）
	@$(SAIL) bin pint --test

fix: ## コードの書き方を直す（Pint）
	@$(SAIL) bin pint

# ---------- 本番の DB（TiDB Cloud）。.env を本番に向けてから使う ----------

migrate-status-prod: guard-prod ## 本番の DB のマイグレーションの実行状況を見る
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) migrate:status

migrate-prod: guard-prod ## 本番の DB にマイグレーションする（確認してから --force で実行）
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) migrate:status
	@printf '\n本番の DB（%s）にマイグレーションします。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) migrate --force

geocode-dry-prod: guard-prod ## 本番の DB で、緯度・経度が空の神社に入る値を確かめるだけ
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) shrines:geocode --dry-run

area-codes-dry-prod: guard-prod ## 本番の DB で、市区町村コードが空の市区町村に入る値を確かめるだけ
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) areas:fill-codes --dry-run

area-codes-prod: guard-prod ## 本番の DB で、市区町村コードが空の市区町村にコードを入れる（確認してから実行）
	@$(ARTISAN) config:clear --quiet
	@printf '本番の DB（%s）の市区町村にコードを入れます。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) areas:fill-codes

geocode-prod: guard-prod ## 本番の DB で、緯度・経度が空の神社に住所から入れる（確認してから実行）
	@$(ARTISAN) config:clear --quiet
	@printf '本番の DB（%s）の神社に緯度・経度を入れます。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) shrines:geocode

links-dry-prod: guard-prod ## 本番の DB で、公式サイト・公式Instagram が空の神社に入る値を確かめるだけ
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) shrines:fill-links --dry-run

links-prod: guard-prod ## 本番の DB で、公式サイト・公式Instagram が空の神社に調べた URL を入れる（確認してから実行）
	@$(ARTISAN) config:clear --quiet
	@printf '本番の DB（%s）の神社に公式サイト・公式Instagram を入れます。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) shrines:fill-links

founded-dry-prod: guard-prod ## 本番の DB で、創建が空の神社に入る値を確かめるだけ
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) shrines:fill-founded --dry-run

founded-prod: guard-prod ## 本番の DB で、創建が空の神社に調べた創建年を入れる（確認してから実行）
	@$(ARTISAN) config:clear --quiet
	@printf '本番の DB（%s）の神社に創建年を入れます。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) shrines:fill-founded

sakes-dry-prod: guard-prod ## 本番の DB に入る地酒を確かめるだけ
	@$(ARTISAN) config:clear --quiet
	@$(ARTISAN) sakes:fill --photos --dry-run

sakes-prod: guard-prod ## 本番の DB に、まだない地酒を写真つきで入れる（確認してから実行）
	@$(ARTISAN) config:clear --quiet
	@printf '本番の DB（%s）に地酒を写真つきで入れます。よければ y: ' '$(DB_HOST_NOW)'; read ans; [ "$$ans" = y ] || { echo 'やめました'; exit 1; }
	@$(ARTISAN) sakes:fill --photos

# ---------- 安全装置 ----------

db-host: ## いま .env でつないでいる DB のホストを出す
	@case '$(DB_HOST_NOW)' in *$(PROD_HOST_PATTERN)*) echo "DB: $(DB_HOST_NOW)（本番）";; *) echo "DB: $(DB_HOST_NOW)（開発）";; esac

guard-dev:
	@case '$(DB_HOST_NOW)' in *$(PROD_HOST_PATTERN)*) \
	echo '.env が本番の DB（$(DB_HOST_NOW)）を向いています。本番に対しては make help の *-prod のコマンドを使ってください'; exit 1;; esac

guard-prod:
	@case '$(DB_HOST_NOW)' in *$(PROD_HOST_PATTERN)*) ;; *) \
	echo '.env が本番の DB を向いていません（いま: $(DB_HOST_NOW)）。README の「本番（TiDB Cloud）につなぐ」の手順で .env を書き換えてください'; exit 1;; esac
