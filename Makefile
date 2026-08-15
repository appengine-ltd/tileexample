SHELL := /bin/bash
APP := backend

.DEFAULT_GOAL := help

.PHONY: help up down restart install assets seed reset test ci lint types logs simulate ps artisan

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

up: ## Build images and boot the stack (tile38, app, reverb, simulator)
	docker compose up -d --build

down: ## Stop all containers
	docker compose down

restart: down up ## Down, then up

install: ## Install backend deps and build frontend assets
	@docker compose run --rm app composer install --no-interaction --prefer-dist
	@cd $(APP) && npm ci
	@cd $(APP) && npm run build

assets: ## Build frontend assets (host npm)
	@cd $(APP) && npm run build

seed: ## (Re)create fences, webhooks and the simulated fleet
	@docker compose exec app php artisan demo:seed

reset: ## Reset Tile38 and reseed everything
	@docker compose exec app php artisan demo:reset

test: ## Run backend + frontend test suites
	@docker compose run --rm app php artisan test --testsuite=Feature
	@docker compose run --rm app php artisan test --testsuite=Integration
	@cd $(APP) && npm run test

ci: ## Full check: style, types, tests
	@docker compose run --rm app composer lint:check
	@docker compose run --rm app composer types:check
	@docker compose run --rm app php artisan test
	@cd $(APP) && npm run lint:check
	@cd $(APP) && npm run types:check
	@cd $(APP) && npm run test

lint: ## Pint style check
	@docker compose run --rm app composer lint:check

types: ## PHPStan type check
	@docker compose run --rm app composer types:check

logs: ## Tail app logs
	@docker compose logs -f app

simulate: ## Tail simulator logs
	@docker compose logs -f simulator

ps: ## Container status
	@docker compose ps

artisan: ## Run an artisan command, e.g. make artisan C="tinker"
	@docker compose exec app php artisan $(C)
