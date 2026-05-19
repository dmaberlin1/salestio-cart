.PHONY: help build up down test test-unit test-integration shell logs

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

build: ## Build Docker images
	docker compose build

up: ## Start services
	docker compose up -d

down: ## Stop services
	docker compose down

shell: ## Open shell in app container
	docker compose exec app sh

logs: ## Follow logs
	docker compose logs -f

test: ## Run all tests
	docker compose exec app php vendor/bin/phpunit --colors=always

test-unit: ## Run unit tests only
	docker compose exec app php vendor/bin/phpunit --testsuite Unit --colors=always

test-integration: ## Run integration tests only
	docker compose exec app php vendor/bin/phpunit --testsuite Integration --colors=always

test-coverage: ## Run tests with coverage report (requires Xdebug)
	docker compose exec app php -d xdebug.mode=coverage vendor/bin/phpunit --coverage-text

cache-clear: ## Clear Symfony cache
	docker compose exec app php bin/console cache:clear

cs-check: ## Check code style (requires PHP-CS-Fixer)
	docker compose exec app php vendor/bin/php-cs-fixer fix --dry-run --diff

install: ## Install PHP dependencies
	docker compose exec app composer install
