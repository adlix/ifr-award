# CodeIgniter Docker-Starter

Dieses Projekt stellt CodeIgniter 4 vollständig über Docker bereit.

## Enthalten

- PHP 8.5 mit Apache und CodeIgniter 4
- MariaDB 11.4
- Benutzerregistrierung und Anmeldung mit CodeIgniter Shield
- Twig 3 für die Anwendungs-Views
- SMTP-Konfiguration mit Mailpit für die lokale Entwicklung

## Start

```bash
cp .env.example .env
docker compose up --build
```

Beim ersten Start werden die Datenbankmigrationen automatisch ausgeführt.

Bei einem Update einer laufenden Installation müssen neue Migrationen vor der
Nutzung der aktualisierten Anwendung ausgeführt werden:

```bash
docker compose exec app php spark migrate --all
```

In Produktion muss `CI_ENVIRONMENT = production` in der effektiven Umgebung
aktiv sein. Technische Fehler werden dann nicht im Browser angezeigt, sondern
protokolliert und über die SMTP-Konfiguration an `hallo@adlix.de` gemeldet.

- Anwendung: <http://localhost:8082>
- Mailpit: <http://localhost:8025>

Registrierung und Anmeldung sind über `/register` und `/login` erreichbar.
Nach der Anmeldung kann unter `/account` eine SMTP-Testmail versendet werden.

### Admin anlegen

Nach den Migrationen legt dieses SQL-Skript `matthias.zillig@adlix.de` als aktiven
Benutzer mit der Rolle `admin` an:

```bash
docker compose exec -T database sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < scripts/create-admin.sql
```

Bei einem vorhandenen Konto bleibt das Passwort erhalten. Wiederholte Aufrufe
erzeugen keine zusätzlichen Konten oder Admin-Zuordnungen. Das initiale Passwort
wird separat mitgeteilt; im Skript steht nur dessen Hash.

SMTP-Zugangsdaten und Ports werden in `.env` konfiguriert. Der Host-Port ist standardmäßig 8082 (`APP_PORT`); innerhalb des Docker-Netzwerks ist die Anwendung unter `app:80` erreichbar.

```bash
docker compose exec app composer test
```

---

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
