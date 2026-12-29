# API de réservation

## Prérequis

- PHP 8.3 ou plus, avec `pdo_mysql`, `mbstring`, `intl`, `sodium`, `zip`
- Composer 2
- MySQL 8.4 (Laragon, ou `docker compose -f infra/docker-compose.yml up -d`)

Sous Laragon, activer l'extension `zip` (menu PHP, Extensions) pour que Composer fonctionne.

## Installation

```sh
mysql -uroot -e "CREATE DATABASE oya_reservation; CREATE DATABASE oya_reservation_test;"
composer setup             # installe, migre et lie le dossier des photos
php artisan serve          # http://localhost:8000/api/v1/resources
php artisan schedule:work  # expiration des demandes en attente
```

`composer setup` charge des données de démonstration (environnement local uniquement). Comptes :
`admin@`, `manager@`, `agent@` et `client@example.com`, mot de passe `mot-de-passe-demo`.

## Contrôles

```sh
composer check   # Pint, Larastan niveau 8, Deptrac, tests
```

Les tests utilisent la base `oya_reservation_test`. Les tests de concurrence lancent des processus
PHP séparés et prennent environ une minute.

## Organisation

Chaque module de `app/Modules/` suit la même structure : `Contracts` (seule partie visible des autres
modules), `Domain` (sans Laravel), `Application`, `Infrastructure`, `Presentation`, `Tests`.
Les règles de dépendance sont dans `deptrac.layers.yaml` et `deptrac.modules.yaml`.

## Authentification

- Site web et backoffice : appeler `GET /sanctum/csrf-cookie`, puis envoyer `X-XSRF-TOKEN`. Les
  domaines autorisés sont `SANCTUM_STATEFUL_DOMAINS` et `FRONTEND_ORIGINS`.
- Mobile : `POST /api/v1/auth/login` renvoie un jeton à envoyer en `Authorization: Bearer`.

En production : `APP_DEBUG=false` et `SESSION_SECURE_COOKIE=true`.

La documentation interactive (Swagger UI) est sur http://localhost:8000/docs. Elle affiche
`contracts/openapi.yaml` et est masquée en production, sauf avec `API_DOCS_ENABLED=true`. Pour essayer
une route protégée, appeler `POST /auth/login`, puis coller le jeton dans « Authorize » (`bearer`).

Les autres services (file d’attente, temps réel) sont décrits dans [docs/installation-exploitation.md](docs/installation-exploitation.md).
