[Türkçe](INSTALL.md) · [English](INSTALL.en.md) · [Deutsch](INSTALL.de.md)

# Installation

Verwenden Sie eine neue lokale Testumgebung mit PHP 8.3, Composer 2, MariaDB 11.4 und Node 26. Ersetzen Sie keinen vorhandenen Schlüssel. Entpacken Sie das ZIP und führen Sie im Projektverzeichnis folgende Befehle aus.

```sh
php -r "is_dir('storage/framework/cache/data') || mkdir('storage/framework/cache/data',0750,true);"
php -r "is_dir('storage/framework/sessions') || mkdir('storage/framework/sessions',0750,true);"
php -r "is_dir('storage/framework/views') || mkdir('storage/framework/views',0750,true);"
php -r "is_dir('storage/logs') || mkdir('storage/logs',0750,true);"
php -r "if (!file_exists('.env')) copy('.env.example','.env');"
composer install
npm ci --ignore-scripts
```

Erstellen Sie eine leere Datenbank und einen eigenen Benutzer. Tragen Sie vor der Migration die Zugangsdaten in die lokale .env ein.

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bkstok
DB_USERNAME=
DB_PASSWORD=
```

```sh
php artisan key:generate
php artisan migrate
npm run check
npm run build
php artisan bkstok:demo --admin
php artisan serve --host=127.0.0.1
```

Melden Sie sich unter http://127.0.0.1:8000 als demo-admin mit dem erzeugten Passwort an. Verwenden Sie die Testdaten nur lokal.

## SFTP

Standardmäßig deaktiviert. Setzen Sie `"remote": true` nur in ausgewählten Einträgen des externen Sicherungsplans. Verwenden Sie ein separates SFTP-Konto. Speichern Sie den Schlüssel außerhalb von Projekt und Webverzeichnis. Prüfen Sie den SHA256-Fingerabdruck unabhängig. Kopien werden nicht automatisch gelöscht. Laden Sie die Kopie herunter und testen Sie die Wiederherstellung isoliert.

`BKSTOK_VAULT_PLAN_FILE`, `BKSTOK_SFTP_HOST`, `BKSTOK_SFTP_PORT`, `BKSTOK_SFTP_USER`, `BKSTOK_SFTP_KEY_FILE`, `BKSTOK_SFTP_FINGERPRINT`, `BKSTOK_SFTP_ROOT`

```sh
php artisan bkstok:vault-due
```

## Festes Webverzeichnis

Behalten Sie die Anwendung bei jedem Update direkt im Domainverzeichnis ohne Versionsunterordner. Geben Sie nur public_html/ für das Web frei. Spiegeln Sie public/ einschließlich versteckter Dateien und erstellter Assets nach public_html/. Verwenden Sie für index.php ausschließlich deploy/public_html/index.php. Bewahren Sie Inhalt und Rechte von .env und storage/. Lagern Sie Archive und Sicherungen außerhalb des Domainverzeichnisses.
