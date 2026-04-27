# Business Finance Manager — developer entrypoint.
# All host commands flow through Docker Compose. Never run PHP/Node/Composer
# on the host — see ADR-0002.

DC          := docker compose
APP         := $(DC) exec app
APP_T       := $(DC) exec -T app

UID         ?= $(shell id -u)
GID         ?= $(shell id -g)
export UID
export GID

.DEFAULT_GOAL := help

# ---------------------------------------------------------------------------
# Lifecycle
# ---------------------------------------------------------------------------

.PHONY: help
help: ## Show this help
	@awk 'BEGIN {FS = ":.*##"; printf "Targets:\n"} /^[a-zA-Z0-9_.-]+:.*##/ { printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)

.PHONY: init
init: ## First-time setup: copy .env, build, install deps, key:generate, migrate
	@test -f .env || cp .env.example .env
	$(MAKE) build
	$(MAKE) up
	$(APP) composer install
	$(APP) php artisan key:generate
	$(APP) php artisan storage:link || true
	$(APP) php artisan migrate

.PHONY: build
build: ## Build images
	$(DC) build

.PHONY: up
up: ## Start the stack in the background
	$(DC) up -d

.PHONY: down
down: ## Stop and remove containers
	$(DC) down

.PHONY: restart
restart: ## Restart the app + nginx + queue + scheduler
	$(DC) restart app nginx queue scheduler

.PHONY: logs
logs: ## Tail logs (all services)
	$(DC) logs -f --tail=100

.PHONY: logs-app
logs-app: ## Tail app logs only
	$(DC) logs -f --tail=200 app queue scheduler

.PHONY: ps
ps: ## Show container status
	$(DC) ps

.PHONY: shell
shell: ## Bash shell inside app container
	$(APP) bash

.PHONY: tinker
tinker: ## Laravel Tinker REPL
	$(APP) php artisan tinker

# ---------------------------------------------------------------------------
# Database
# ---------------------------------------------------------------------------

.PHONY: migrate
migrate: ## Run pending migrations
	$(APP) php artisan migrate

.PHONY: migrate-status
migrate-status: ## Show migration status
	$(APP) php artisan migrate:status

.PHONY: rollback
rollback: ## Roll back the last migration batch
	$(APP) php artisan migrate:rollback

.PHONY: fresh
fresh: ## Drop all tables and re-run migrations + seeders (DEV ONLY)
	$(APP) php artisan migrate:fresh --seed

.PHONY: seed
seed: ## Run database seeders
	$(APP) php artisan db:seed

.PHONY: psql
psql: ## Open a psql shell against the dev database
	$(DC) exec postgres psql -U $${DB_USERNAME:-app} -d $${DB_DATABASE:-app}

# ---------------------------------------------------------------------------
# Quality gates
# ---------------------------------------------------------------------------

.PHONY: test
test: ## Run the full Pest suite
	$(APP_T) php artisan test

.PHONY: test-coverage
test-coverage: ## Run Pest with coverage
	$(APP_T) php artisan test --coverage

.PHONY: pint
pint: ## Run Laravel Pint (auto-format)
	$(APP_T) ./vendor/bin/pint

.PHONY: pint-check
pint-check: ## Run Pint in check mode (CI)
	$(APP_T) ./vendor/bin/pint --test

.PHONY: stan
stan: ## Run PHPStan (Larastan) at level 8
	$(APP_T) ./vendor/bin/phpstan analyse --memory-limit=1G

.PHONY: check
check: pint-check stan test ## Run all quality gates (pint + stan + test)

# ---------------------------------------------------------------------------
# Frontend
# ---------------------------------------------------------------------------

.PHONY: npm-install
npm-install: ## Install JS dependencies
	$(DC) exec node npm install

.PHONY: dev
dev: ## Run Vite dev server (foreground)
	$(DC) logs -f node

.PHONY: assets
assets: ## Build production assets
	$(DC) run --rm node npm run build

# ---------------------------------------------------------------------------
# Docs / artisan
# ---------------------------------------------------------------------------

.PHONY: artisan
artisan: ## Run an arbitrary artisan command, e.g. `make artisan cmd="route:list"`
	$(APP) php artisan $(cmd)

.PHONY: api-doc
api-doc: ## Regenerate Scribe API docs
	$(APP) php artisan scribe:generate

.PHONY: cache-clear
cache-clear: ## Clear application caches
	$(APP) php artisan optimize:clear

.PHONY: queue-restart
queue-restart: ## Tell queue workers to restart
	$(APP) php artisan queue:restart

# ---------------------------------------------------------------------------
# Module scaffolding (nwidart/laravel-modules)
# ---------------------------------------------------------------------------

.PHONY: module-new
module-new: ## Create a new module: `make module-new name=Foo`
	$(APP) php artisan module:make $(name)
