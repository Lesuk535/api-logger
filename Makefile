# Every command runs via `docker compose run --rm`, which goes through the entrypoint
# that remaps the container user to your host UID (see frankenphp/docker-entrypoint.sh).
# So files written to the bind-mount are owned by YOU (not root) — no fix-perms needed.
# Using `run` (not `exec`) also means tooling works without the stack being up / port 80 free.
DC        = docker compose
HOST_USER = $(shell id -u):$(shell id -g)
PHP       = $(DC) run --rm -T php
CONSOLE   = $(PHP) bin/console

.DEFAULT_GOAL := help
.PHONY: help up down build sh composer console cc fix-perms \
        lint lint-test analyse deptrac check worker \
        migration migration-diff migrate migrate-status

help: ## Show this list
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

up: ## Start the stack (serves the app)
	$(DC) up -d

down: ## Stop the stack
	$(DC) down --remove-orphans

build: ## Rebuild the images
	$(DC) build

sh: ## Interactive shell in the php container
	$(DC) run --rm php bash

composer: ## make composer c="require foo/bar"
	$(PHP) composer $(c)

console: ## make console c="debug:router"
	$(CONSOLE) $(c)

cc: ## Clear the cache
	$(CONSOLE) cache:clear

fix-perms: ## Emergency chown of the whole project to the host user (fixes legacy root files)
	$(DC) run --rm --user root --entrypoint chown php -R $(HOST_USER) /app

## --- Code quality (all through docker compose) ---
lint: ## Fix code style (Pint)
	$(PHP) vendor/bin/pint

lint-test: ## Check code style without changing files
	$(PHP) vendor/bin/pint --test

analyse: ## Static analysis (PHPStan)
	$(PHP) sh -c 'bin/console cache:warmup && vendor/bin/phpstan analyse'

deptrac: ## Check module boundaries (Deptrac)
	$(PHP) vendor/bin/deptrac analyse --config-file=deptrac.yaml

check: lint-test analyse deptrac ## Run all checks together

worker: ## Run the queue worker (for the redis transport)
	$(CONSOLE) messenger:consume async -vv

## --- Migrations (each one lands inside its own module) ---
# New empty migration in a module of the core package: make migration m=Example
migration: ## make migration m=Example  (generate a migration into module m)
	$(CONSOLE) doctrine:migrations:generate \
		--namespace='ApiLogger\Core\$(m)\Infrastructure\Persistence\Migrations'

# Diff from a module's mapping: make migration-diff m=Example
migration-diff: ## make migration-diff m=Example  (schema diff into module m)
	$(CONSOLE) doctrine:migrations:diff \
		--namespace='ApiLogger\Core\$(m)\Infrastructure\Persistence\Migrations'

migrate: ## Apply all migrations (from every module)
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

migrate-status: ## Show migration status
	$(CONSOLE) doctrine:migrations:status
