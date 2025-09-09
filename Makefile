up:
	docker-compose --env-file src/.env up -d --build

down:
	docker-compose --env-file src/.env down

restart:
	docker-compose --env-file src/.env restart

logs:
	docker-compose --env-file src/.env logs -f

app:
	docker-compose --env-file src/.env exec app bash

composer:
	docker-compose --env-file src/.env exec app composer $(filter-out $@,$(MAKECMDGOALS))

artisan:
	docker-compose --env-file src/.env exec app php artisan $(filter-out $@,$(MAKECMDGOALS))

test:
	docker-compose --env-file src/.env exec app php artisan test

%:
	@: