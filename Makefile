DC = docker compose
EXEC = $(DC) exec
LOGS = $(DC) logs -f

up:
	$(DC) up -d --build

prod:
	$(DC) -f docker-compose.yml up --build

clear-cache:
	$(DC) -f docker-compose.yml build --no-cache

down:
	$(DC) down

restart: down up

UID := $(shell id -u)
GID := $(shell id -g)

EXEC := docker compose exec --user $(UID):$(GID) app

test:
	$(EXEC) php artisan test

test-filter:
	$(EXEC) php artisan test --filter=$(filter)

composer:
	$(EXEC) composer $(cmd)

artisan:
	$(EXEC) php artisan $(cmd)