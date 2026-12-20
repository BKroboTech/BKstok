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
