# Espace Client - Symfony 7 + Vue 3 (Docker)

Application simple d'espace client avec inscription, connexion, réinitialisation de mot de passe et formulaire de contact avec pièce jointe (2Mo) et limitation à 1 message/heure.

## Démarrage rapide

Prérequis: Docker et Docker Compose

1. Cloner le repo, puis copier les exemples d'environnement si besoin
2. Lancer les conteneurs:

```bash
docker compose build
docker compose up -d
```

3. Accéder à l'application: `http://localhost:8080`

Le frontend est servi par Nginx, les requêtes API sous `/api` sont routées vers Symfony (PHP-FPM).

## Services
- PHP-FPM (Symfony): `app_php`
- Nginx: `app_nginx` (port 8080)
- MySQL: `app_db` (port 3306)
- Frontend builder (Node): `app_frontend` (construit le dossier `dist` monté dans Nginx)

## Variables d'environnement
Les plus importantes (déjà configurées dans `docker-compose.yml`):
- `DATABASE_URL`: `mysql://app:app@db:3306/app?serverVersion=8.0`
- `MAILER_DSN`: `file:///app/var/mails` (les emails sont stockés en fichiers dans `var/mails`)

## Première installation backend (base de données)
Une fois les conteneurs démarrés, exécuter les commandes suivantes pour préparer la base:

```bash
docker compose exec php php bin/console doctrine:database:create || true
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

## Tests

```bash
docker compose exec php php bin/phpunit
```

## Développement
Le frontend est construit via le service `frontend` (Node) et servi par Nginx depuis un volume nommé. Relancer `docker compose up -d --build` après des changements front pour reconstruire.

## Commande cron (rapport des connexions quotidiennes)

```bash
docker compose exec php php bin/console app:report-daily-logins
```

Affiche le nombre d'utilisateurs connectés aujourd'hui (basé sur `lastLoginAt`).