.PHONY: up down build install logs shell-backend shell-frontend migrate fresh seed

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build --no-cache

install: build up
	@echo "Waiting for containers..."
	@sleep 5
	docker compose exec backend php artisan key:generate
	docker compose exec backend php artisan migrate --seed
	@echo ""
	@echo "Questik is ready at http://localhost"

logs:
	docker compose logs -f

shell-backend:
	docker compose exec backend bash

shell-frontend:
	docker compose exec frontend sh

migrate:
	docker compose exec backend php artisan migrate

fresh:
	docker compose exec backend php artisan migrate:fresh --seed

seed:
	docker compose exec backend php artisan db:seed
